<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\BahanAjar;
use App\Models\User;

class BahanAjarPolicy
{
    /**
     * Determine whether the user can view a teaching material document.
     */
    public function view(User $user, BahanAjar $bahanAjar): bool
    {
        if ($user->role === UserRole::Kepsek) {
            return true;
        }

        return $user->role === UserRole::Guru && $bahanAjar->guru_id === $user->id;
    }

    /**
     * Determine whether the user can upload teaching materials.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::UploadBahanAjar);
    }

    /**
     * Determine whether the user can add supervision notes (Supel) to the material.
     */
    public function review(User $user, BahanAjar $bahanAjar): bool
    {
        return $user->hasPermission(Permission::ManageSupervisi);
    }

    /**
     * Determine whether the user can delete a teaching material.
     * ABAC rule: teachers may only delete their own material before it is reviewed in Supel.
     */
    public function delete(User $user, BahanAjar $bahanAjar): bool
    {
        return $user->role === UserRole::Guru
            && $bahanAjar->guru_id === $user->id
            && $bahanAjar->catatan_supel === null;
    }
}
