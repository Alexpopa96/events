<?php

namespace App\Http\Controllers\Planning\Plus;

use App\Http\Controllers\Controller;
use App\Models\EventPhoto;
use App\Support\Planning\AlbumImage;
use App\Support\Planning\PlusEvent;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/** The organiser's side of the shared album. */
class AlbumController extends Controller
{
    private const PER_PAGE = 60;

    public function index(Request $request): Response
    {
        $event = PlusEvent::require($request->user());

        if (! $event->album_token) {
            $event->update(['album_token' => Str::random(32)]);
        }

        $link = route('album.show', $event->album_token);
        $photos = $event->photos()->latest('id')->paginate(self::PER_PAGE);

        return Inertia::render('Client/Planning/Album', [
            'link' => $link,
            // Drawn here so the link never leaves for an outside QR service.
            'qr' => 'data:image/svg+xml;base64,'.base64_encode(
                (new Writer(new ImageRenderer(new RendererStyle(512, 2), new SvgImageBackEnd)))->writeString($link)
            ),
            'shared' => $event->album_shared,
            'total' => $photos->total(),
            'nextPage' => $photos->nextPageUrl(),
            'previousPage' => $photos->previousPageUrl(),
            'photos' => collect($photos->items())->map(fn (EventPhoto $photo) => [
                'id' => $photo->id,
                'name' => $photo->uploader_name,
                'url' => route('planning.album.photo', $photo),
                'thumb' => route('planning.album.photo', [$photo, 'small' => 1]),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $event = PlusEvent::require($request->user());
        AlbumImage::store($event, $this->validatedPhoto($request), $request->user()->name);

        return back();
    }

    public function settings(Request $request): RedirectResponse
    {
        PlusEvent::require($request->user())->update($request->validate(['album_shared' => ['required', 'boolean']]));

        return back();
    }

    /** A new link, for when the old one reached people it should not have. */
    public function reset(Request $request): RedirectResponse
    {
        PlusEvent::require($request->user())->update(['album_token' => Str::random(32)]);

        return back()->with('success', ['message' => 'Linkul și codul QR au fost schimbate.']);
    }

    public function photo(Request $request, EventPhoto $photo)
    {
        $this->authorizePhoto($request, $photo);

        return Storage::disk('local')->response($request->boolean('small') ? $photo->thumb_path : $photo->path, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    public function destroy(Request $request, EventPhoto $photo): RedirectResponse
    {
        $this->authorizePhoto($request, $photo);
        $photo->delete();

        return back();
    }

    public function download(Request $request): BinaryFileResponse
    {
        $event = PlusEvent::require($request->user());
        $photos = $event->photos()->orderBy('id')->get();
        abort_if($photos->isEmpty(), 404);

        set_time_limit(300);
        $path = tempnam(sys_get_temp_dir(), 'album');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        foreach ($photos as $index => $photo) {
            $name = sprintf('poza-%04d.jpg', $index + 1);
            $zip->addFile(Storage::disk('local')->path($photo->path), $name);
            // Already compressed, so storing is enough.
            $zip->setCompressionName($name, ZipArchive::CM_STORE);
        }

        $zip->close();

        return response()->download($path, 'album-eveniment.zip')->deleteFileAfterSend();
    }

    private function validatedPhoto(Request $request)
    {
        return $request->validate(
            ['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:15360']],
            ['photo.*' => 'Alege o poză JPG, PNG sau WebP de cel mult 15 MB.']
        )['photo'];
    }

    private function authorizePhoto(Request $request, EventPhoto $photo): void
    {
        abort_unless($photo->client_event_id === PlusEvent::require($request->user())->id, 403);
    }
}
