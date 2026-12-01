<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\RekapKehadiran;
use App\Models\User;

class RekapKehadiranPolicy
{
    /**
     * Determine whether the user can view a monthly attendance summary.
     */
    public function view(User $user, RekapKehadiran $rekap): bool
    {
        if ($user->role === UserRole::Kepsek) {
            return true;
        }

        return $rekap->user_id === $user->id;
    }

    /**
     * Determine whether the user can submit a monthly attendance summary.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::SubmitRekapKehadiran);
    }

    /**
     * Determine whether the user can update their own monthly attendance summary.
     */
    public function update(User $user, RekapKehadiran $rekap): bool
    {
        return $user->hasPermission(Permission::SubmitRekapKehadiran)
            && $rekap->user_id === $user->id;
    }
}
