<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use App\Models\AssistantMessage;
use App\Models\User;
use App\Support\Assistant\Assistant;
use App\Support\Planning\PlanningEvent;
use App\Support\Planning\PlusEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AssistantController extends Controller
{
    /** The conversation, for the chat panel. */
    public function index(Request $request): JsonResponse
    {
        abort_unless(filled(config('services.anthropic.key')), 404);

        $event = PlusEvent::require($request->user());

        return response()->json([
            'remaining' => $this->remaining($request->user()),
            'messages' => AssistantMessage::where('user_id', $request->user()->id)
                ->where('client_event_id', $event->id)
                ->whereNull('hidden_at')
                ->latest('id')->take(40)
                ->get(['id', 'role', 'content', 'cards'])
                ->reverse()->values(),
        ]);
    }

    /** Streams the answer as server-sent events: `text` pieces, then `done` or `failed`. */
    public function send(Request $request, Assistant $assistant): StreamedResponse
    {
        abort_unless(filled(config('services.anthropic.key')), 404);

        $text = $request->validate(
            ['message' => ['required', 'string', 'max:500']],
            ['message.required' => 'Scrie o întrebare.', 'message.max' => 'Întrebarea e prea lungă (maximum 500 de caractere).'],
        )['message'];

        $user = $request->user();
        $event = PlusEvent::require($user);

        // Locked so that parallel requests cannot all pass the daily limit.
        $question = Cache::lock("assistant:{$user->id}", 10)->block(5, function () use ($user, $event, $text) {
            abort_if($this->remaining($user) < 1, 429, 'Ai folosit toate întrebările de azi.');

            return AssistantMessage::create([
                'user_id' => $user->id,
                'client_event_id' => $event->id,
                'role' => AssistantMessage::USER,
                'content' => $text,
            ]);
        });

        return response()->stream(function () use ($assistant, $user, $event, $question, $text) {
            // The answer is paid for, so keep it even if the client leaves mid-way.
            ignore_user_abort(true);
            set_time_limit(120);

            $send = function (string $name, array $data) {
                echo "event: {$name}\ndata: ".json_encode($data, JSON_UNESCAPED_UNICODE)."\n\n";

                if (! app()->runningUnitTests()) {
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                }
            };

            try {
                $reply = $assistant->reply($user, $event, $text, fn (string $delta) => $send('text', ['text' => $delta]));

                AssistantMessage::create([
                    'user_id' => $user->id,
                    'client_event_id' => $event->id,
                    'role' => AssistantMessage::ASSISTANT,
                    'content' => $reply['text'],
                    'cards' => $reply['cards'] ?: null,
                ]);

                $send('done', ['cards' => $reply['cards'], 'remaining' => $this->remaining($user)]);
            } catch (Throwable $exception) {
                report($exception);
                // A failed answer does not count against the limit.
                $question->delete();
                $send('failed', ['message' => 'Asistentul nu a putut răspunde acum. Încearcă din nou.']);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function clear(Request $request): HttpResponse
    {
        $event = PlanningEvent::require($request->user());

        AssistantMessage::where('user_id', $request->user()->id)
            ->where('client_event_id', $event->id)
            ->whereNull('hidden_at')
            ->update(['hidden_at' => now()]);

        return response()->noContent();
    }

    private function remaining(User $user): int
    {
        $limit = (int) config('services.anthropic.daily_limit');
        $since = now('Europe/Bucharest')->startOfDay()->utc();

        $used = AssistantMessage::where('user_id', $user->id)
            ->where('role', AssistantMessage::USER)
            ->where('created_at', '>=', $since)
            ->count();

        return max(0, $limit - $used);
    }
}
