<?php

namespace App\Support\Planning;

use App\Models\ClientEvent;
use App\Models\EventPhoto;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Saves an uploaded picture as a fresh JPEG and its thumbnail. Re-encoding drops the metadata,
 * so the place where a guest's phone took the photo is never shared.
 */
class AlbumImage
{
    public const MAX_PHOTOS = 1000;

    private const MAX_PIXELS = 50_000_000;

    public static function store(ClientEvent $event, UploadedFile $file, ?string $name): EventPhoto
    {
        if ($event->photos()->count() >= self::MAX_PHOTOS) {
            self::fail('Albumul este plin.');
        }

        [$width, $height] = getimagesize($file->getRealPath()) ?: [0, 0];

        if (! $width || $width * $height > self::MAX_PIXELS) {
            self::fail('Poza nu poate fi citită sau este prea mare.');
        }

        // A large photo takes a few hundred MB once unpacked.
        ini_set('memory_limit', '768M');

        $image = @imagecreatefromstring(file_get_contents($file->getRealPath())) ?: self::fail('Poza nu poate fi citită.');
        $image = self::upright($image, $file);

        $base = "event-photos/{$event->id}/".Str::random(32);
        Storage::disk('local')->put("{$base}.jpg", self::jpeg($image, 2560, 85));
        Storage::disk('local')->put("{$base}-small.jpg", self::jpeg($image, 480, 75));

        return $event->photos()->create(['path' => "{$base}.jpg", 'thumb_path' => "{$base}-small.jpg", 'uploader_name' => $name]);
    }

    /** A fresh JPEG of an uploaded picture, upright, no larger than $side and without metadata. */
    public static function encode(UploadedFile $file, int $side, int $quality = 85): string
    {
        [$width, $height] = getimagesize($file->getRealPath()) ?: [0, 0];

        if (! $width || $width * $height > self::MAX_PIXELS) {
            self::fail('Poza nu poate fi citită sau este prea mare.');
        }

        ini_set('memory_limit', '768M');
        $image = @imagecreatefromstring(file_get_contents($file->getRealPath())) ?: self::fail('Poza nu poate fi citită.');

        return self::jpeg(self::upright($image, $file), $side, $quality);
    }

    /** Phones save the picture sideways and note the rotation in the metadata we are about to drop. */
    private static function upright(GdImage $image, UploadedFile $file): GdImage
    {
        if ($file->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $angle = match ((int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }

    private static function jpeg(GdImage $image, int $side, int $quality): string
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $side / max($width, $height));
        $target = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        // Transparent parts would otherwise turn black.
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $image, 0, 0, 0, 0, imagesx($target), imagesy($target), $width, $height);

        ob_start();
        imagejpeg($target, null, $quality);

        return ob_get_clean();
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['photo' => $message]);
    }
}
