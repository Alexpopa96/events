<?php

namespace App\Support\Offers;

use App\Models\Offer;
use App\Models\OfferRevision;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/** The proposal as a PDF: what the client asked for and what the provider answers. */
class OfferPdf
{
    public static function render(Offer $offer, ?OfferRevision $revision = null): string
    {
        $offer->loadMissing(['quoteRequest.category', 'providerProfile.user', 'listing']);
        $version = $revision ?? $offer->revisions()->get()->last();

        // Only the glyphs used are embedded, which keeps the attachment small.
        return Pdf::setOption('isFontSubsettingEnabled', true)->loadView('pdf.offer', [
            'offer' => $offer,
            // Offers sent before revisions existed print from the offer itself.
            'terms' => $version ?? $offer,
            'number' => $version?->version,
            'request' => $offer->quoteRequest,
            'provider' => $offer->providerProfile,
            'changes' => OfferChanges::between($offer->quoteRequest, $version ?? $offer),
            'logo' => self::logo($offer->providerProfile->logo_path),
            'brand' => self::brand(),
        ])->setPaper('a4')->output();
    }

    private static function brand(): ?string
    {
        $path = public_path('assets/logo-full.png');

        return is_file($path) ? 'data:image/png;base64,'.base64_encode(file_get_contents($path)) : null;
    }

    public static function filename(Offer $offer): string
    {
        return "propunere-{$offer->quote_request_id}-{$offer->id}.pdf";
    }

    /** Embedded as data, so the PDF engine never has to fetch anything. */
    private static function logo(?string $path): ?string
    {
        $disk = Storage::disk('public');

        if (! $path || ! $disk->exists($path) || ! in_array($disk->mimeType($path), ['image/png', 'image/jpeg'], true)) {
            return null;
        }

        return 'data:'.$disk->mimeType($path).';base64,'.base64_encode($disk->get($path));
    }
}
