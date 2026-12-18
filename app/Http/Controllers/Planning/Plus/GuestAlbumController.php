<?php

namespace App\Http\Controllers\Planning\Plus;

use App\Http\Controllers\Controller;
use App\Models\ClientEvent;
use App\Models\EventPhoto;
use App\Support\Planning\AlbumImage;
use App\Support\Planning\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/** The page behind the QR code: guests send their photos without an account. */
class GuestAlbumController extends Controller
{
    public function show(string $token): Response
    {
        $event = $this->event($token);
        $photos = $event->album_shared ? $event->photos()->latest('id')->paginate(60) : null;

        return Inertia::render('Invitation/Album', [
            'token' => $token,
            'title' => Invitation::for($event)['title'],
            'shared' => $event->album_shared,
            'nextPage' => $photos?->nextPageUrl(),
            'previousPage' => $photos?->previousPageUrl(),
            'photos' => collect($photos?->items())->map(fn (EventPhoto $photo) => [
                'id' => $photo->id,
                'name' => $photo->uploader_name,
                'url' => route('album.photo', [$token, $photo]),
                'thumb' => route('album.photo', [$token, $photo, 'small' => 1]),
            ]),
        ]);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $event = $this->event($token);
        $data = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'name' => ['nullable', 'string', 'max:80'],
        ], ['photo.*' => 'Alege o poză JPG, PNG sau WebP de cel mult 15 MB.']);

        AlbumImage::store($event, $data['photo'], $data['name'] ?? null);

        return back();
    }

    public function photo(Request $request, string $token, EventPhoto $photo)
    {
        $event = $this->event($token);
        abort_unless($event->album_shared && $photo->client_event_id === $event->id, 404);

        return Storage::disk('local')->response($request->boolean('small') ? $photo->thumb_path : $photo->path, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    private function event(string $token): ClientEvent
    {
        return ClientEvent::where('album_token', $token)->whereNotNull('plus_at')->firstOrFail();
    }
}
