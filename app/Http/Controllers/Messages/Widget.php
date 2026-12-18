<?php

namespace App\Http\Controllers\Messages;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Support\Inbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The floating chat bubble's data: the thread list, plus the open thread.
 */
class Widget extends Controller
{
    public function __invoke(Request $request, ?Conversation $conversation = null): JsonResponse
    {
        $user = $request->user();

        if ($conversation) {
            $side = Inbox::sideOf($user);
            abort_unless($conversation->sideFor($user) === $side, 404);
            $conversation->markReadBy($side);
        }

        $props = Inbox::props($user, $conversation);

        return response()->json([
            'conversations' => $props['conversations'],
            'active' => $props['active'],
            'unread' => Inbox::unreadCount($user),
        ]);
    }
}
