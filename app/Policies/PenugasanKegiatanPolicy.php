<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\PenugasanKegiatan;
use App\Models\User;

class PenugasanKegiatanPolicy
{
    /**
     * Determine whether the user can view an assignment record.
     */
    public function view(User $user, PenugasanKegiatan $penugasan): bool
    {
        if ($user->role === UserRole::Kepsek) {
            return true;
        }

        return $penugasan->penerima_id === $user->id;
    }

    /**
     * Determine whether the user can create an assignment.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ManageAssignments);
    }

    /**
     * Determine whether the user can upload activity proof for an assignment.
     * ABAC rule: only the assigned recipient (Guru or Staff) may submit proof.
     */
    public function submitBukti(User $user, PenugasanKegiatan $penugasan): bool
    {
        return $user->hasPermission(Permission::SubmitPenugasanBukti)
            && $penugasan->penerima_id === $user->id;
    }

    /**
     * Determine whether the user can provide Kepala Sekolah feedback on an assignment.
     */
    public function giveFeedback(User $user, PenugasanKegiatan $penugasan): bool
    {
        return $user->role === UserRole::Kepsek
            && $penugasan->bukti_url !== null;
    }
}
