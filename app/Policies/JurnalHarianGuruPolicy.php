<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\JurnalHarianGuru;
use App\Models\User;

class JurnalHarianGuruPolicy
{
    /**
     * Determine whether the user can view a daily journal entry.
     */
    public function view(User $user, JurnalHarianGuru $jurnal): bool
    {
        if ($user->role === UserRole::Kepsek) {
            return true;
        }

        return $user->role === UserRole::Guru && $jurnal->guru_id === $user->id;
    }

    /**
     * Determine whether the user can create daily journal entries.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::CreateJurnalHarian);
    }

    /**
     * Determine whether the user can update a daily journal entry.
     * Submitted journal entries are immutable for audit integrity.
     */
    public function update(User $user, JurnalHarianGuru $jurnal): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete a daily journal entry.
     * Submitted journal entries cannot be deleted by teachers.
     */
    public function delete(User $user, JurnalHarianGuru $jurnal): bool
    {
        return false;
    }
}
