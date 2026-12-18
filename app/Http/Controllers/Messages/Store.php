<?php

namespace App\Http\Controllers\Messages;

use App\Http\Controllers\Controller;
use App\Support\PromotionStats;
use App\Models\Conversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Reply inside an existing thread, from either side.
 */
class Store extends Controller
{
    public function __invoke(Request $request, Conversation $conversation): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $side = $conversation->sideFor($user);

        abort_unless($side, 404);

        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $message = $conversation->addMessage($user, $data['body'], $side);

        if ($side === Conversation::SIDE_CLIENT) {
            PromotionStats::contacted($request, $conversation->listing);
        }

        // The chat bubble posts in the background and stays on whatever page it is over.
        if ($request->wantsJson()) {
            return response()->json(['message' => [
                'id' => $message->id,
                'body' => $message->body,
                'mine' => true,
                'time' => $message->created_at->format('H:i'),
                'day' => $message->created_at->translatedFormat('j F Y'),
            ]]);
        }

        return back();
    }
}
