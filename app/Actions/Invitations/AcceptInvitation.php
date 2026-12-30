<?php

namespace App\Actions\Invitations;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AcceptInvitation
{
    /** The row lock stops two simultaneous requests from using one invitation twice. */
    public function handle(string $token, string $name, string $password): ?User
    {
        return DB::transaction(function () use ($token, $name, $password) {
            $invitation = Invitation::usable()
                ->where('token_hash', Invitation::hashToken($token))
                ->lockForUpdate()
                ->first();

            if ($invitation === null || User::where('email', $invitation->email)->exists()) {
                return null;
            }

            $user = User::forceCreate([
                'name' => $name,
                'email' => $invitation->email,
                'password' => $password,
                'role' => $invitation->role,
                'email_verified_at' => now(),
            ]);

            $invitation->forceFill(['accepted_at' => now()])->save();

            return $user;
        });
    }
}
