<?php

namespace App\Http\Controllers;

use App\Actions\Invitations\AcceptInvitation;
use App\Http\Requests\AcceptInvitationRequest;
use App\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class InvitationAcceptanceController extends Controller
{
    public function show(string $token): Response
    {
        $invitation = Invitation::usable()->where('token_hash', Invitation::hashToken($token))->first();

        return $invitation
            ? response()->view('auth.accept-invitation', compact('invitation', 'token'))
            : response()->view('auth.invalid-invitation', status: 410);
    }

    public function store(AcceptInvitationRequest $request, string $token, AcceptInvitation $accept): RedirectResponse
    {
        $user = $accept->handle($token, $request->validated('name'), $request->validated('password'));

        if ($user === null) {
            return redirect()->route('invitations.accept', $token);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('documents.index')->with('status', 'Su cuenta está lista.');
    }
}
