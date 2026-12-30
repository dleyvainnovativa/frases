<?php

namespace App\Actions\Invitations;

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\InvitationNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SendInvitation
{
    public const VALID_DAYS = 7;

    /** Inviting the same address again replaces its earlier pending invitation. */
    public function handle(string $email, UserRole $role, User $inviter): Invitation
    {
        $token = Str::random(64);

        $invitation = DB::transaction(function () use ($email, $role, $inviter, $token) {
            Invitation::where('email', $email)->whereNull('accepted_at')->delete();

            return Invitation::forceCreate([
                'email' => $email,
                'role' => $role,
                'token_hash' => Invitation::hashToken($token),
                'invited_by' => $inviter->id,
                'expires_at' => now()->addDays(self::VALID_DAYS),
            ]);
        });

        $invitation->notify(new InvitationNotification($token));

        return $invitation;
    }
}
