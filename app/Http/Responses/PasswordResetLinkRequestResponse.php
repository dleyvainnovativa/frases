<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;

/**
 * An unknown email gets the same answer as a known one, so the form
 * cannot be used to find out who has an account.
 */
class PasswordResetLinkRequestResponse implements FailedPasswordResetLinkRequestResponse
{
    public function __construct(protected string $status) {}

    public function toResponse($request)
    {
        if ($this->status !== Password::INVALID_USER) {
            throw ValidationException::withMessages(['email' => [trans($this->status)]]);
        }

        return back()->with('status', trans(Password::RESET_LINK_SENT));
    }
}
