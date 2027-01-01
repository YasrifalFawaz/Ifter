<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Arsip;
use App\Models\User;

class ArsipPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === UserRole::Kepsek;
    }

    public function view(User $user, Arsip $arsip): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }
}
