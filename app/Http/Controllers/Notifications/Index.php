<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class Index extends Controller
{
    public function __invoke(Request $request): Response|JsonResponse
    {
        $notifications = $request->user()
            ->notifications()
            ->latest()
            ->paginate(20)
            ->through(fn (DatabaseNotification $notification) => [
                'id' => $notification->id,
                'title' => $notification->data['title'] ?? '',
                'body' => $notification->data['body'] ?? null,
                'tone' => $notification->data['tone'] ?? 'info',
                'url' => $notification->data['url'] ?? null,
                'read' => $notification->read_at !== null,
                'created_at' => $notification->created_at->diffForHumans(),
                // The heading it sits under in the list.
                'group' => match (true) {
                    $notification->created_at->isToday() => 'Azi',
                    $notification->created_at->isYesterday() => 'Ieri',
                    $notification->created_at->gt(now()->subWeek()) => 'Săptămâna aceasta',
                    default => 'Mai vechi',
                },
            ]);

        // The phone panel under the bell asks for the same list as plain JSON.
        if ($request->wantsJson()) {
            return response()->json($notifications);
        }

        return Inertia::render('Notifications/Index', [
            'notifications' => $notifications,
        ]);
    }
}
