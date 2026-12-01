<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\PenilaianGuru;
use App\Models\User;

class PenilaianGuruPolicy
{
    /**
     * Determine whether the user can view a teacher evaluation score.
     * Staff and peer teachers are strictly blocked.
     */
    public function view(User $user, PenilaianGuru $penilaian): bool
    {
        if ($user->role === UserRole::Kepsek) {
            return true;
        }

        return $user->role === UserRole::Guru && $penilaian->guru_id === $user->id;
    }

    /**
     * Determine whether the user can create or update teacher evaluations.
     */
    public function manage(User $user): bool
    {
        return $user->hasPermission(Permission::ManageSupervisi);
    }
}
