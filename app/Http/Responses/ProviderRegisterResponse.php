<?php

namespace App\Http\Responses;

use App\Services\EmailVerificationCodeService;
use Laravel\Fortify\Contracts\RegisterResponse;

/** A new provider lands on the email code screen, like a new client does. */
class ProviderRegisterResponse implements RegisterResponse
{
    public function __construct(private readonly EmailVerificationCodeService $codes)
    {
    }

    public function toResponse($request)
    {
        $this->codes->send($request->user());

        return redirect()->route('verification.notice');
    }
}
