<?php

namespace App\Policies;

use App\Models\PhilosophicalPerspective;
use App\Models\User;

class PhilosophicalPerspectivePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function update(User $user, PhilosophicalPerspective $perspective): bool
    {
        return $user->isAdministrator();
    }

    public function delete(User $user, PhilosophicalPerspective $perspective): bool
    {
        return $user->isAdministrator();
    }
}
