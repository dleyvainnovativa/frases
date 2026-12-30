<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;

class InvitationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function delete(User $user, Invitation $invitation): bool
    {
        return $user->isAdministrator() && $invitation->accepted_at === null;
    }
}
