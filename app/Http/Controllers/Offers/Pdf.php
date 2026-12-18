<?php

namespace App\Http\Controllers\Offers;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Support\Offers\OfferPdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Download for the two sides of an offer: the client who asked and the provider who sent it. */
class Pdf extends Controller
{
    public function __invoke(Request $request, Offer $offer): Response
    {
        $user = $request->user();
        $isProvider = $offer->provider_profile_id === $user->providerProfile?->id;
        $isClient = $offer->quoteRequest->user_id === $user->id && $offer->status !== Offer::WITHDRAWN;

        abort_unless($isProvider || $isClient, 404);

        return response(OfferPdf::render($offer), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.OfferPdf::filename($offer).'"',
        ]);
    }
}
