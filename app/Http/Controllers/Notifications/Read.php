<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Read extends Controller
{
    /**
     * Mark one notification as read and continue to the page it points at.
     */
    public function __invoke(Request $request, string $notification): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($notification);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        return $url ? redirect()->to($this->onThisSite($url)) : back();
    }

    /**
     * Stored links carry the address configured when they were queued, which may not be the one
     * being browsed. Our own links are followed on the current host; others are left alone.
     */
    private function onThisSite(string $url): string
    {
        $parts = parse_url($url);
        $ours = [parse_url(config('app.url'), PHP_URL_HOST), 'localhost'];

        if (! in_array($parts['host'] ?? null, $ours, true)) {
            return $url;
        }

        return ($parts['path'] ?? '/')
            .(isset($parts['query']) ? '?'.$parts['query'] : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }
}
