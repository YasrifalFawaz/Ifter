<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\CatatanAnekdot;
use App\Models\User;

class CatatanAnekdotPolicy
{
    /**
     * Determine whether the user can view a specific anecdotal record.
     * Only the owning teacher and the principal (Kepala Sekolah) may view it.
     */
    public function view(User $user, CatatanAnekdot $catatanAnekdot): bool
    {
        if ($user->role === UserRole::Kepsek) {
            return true;
        }

        return $user->role === UserRole::Guru && $catatanAnekdot->guru_id === $user->id;
    }

    /**
     * Determine whether the user can create anecdotal records.
     */
    public function create(User $user): bool
    {
        return $user->role === UserRole::Guru;
    }

    /**
     * Determine whether the user can delete the anecdotal record.
     * Submitted anecdotal records are immutable for audit integrity.
     */
    public function delete(User $user, CatatanAnekdot $catatanAnekdot): bool
    {
        return false;
    }
}
