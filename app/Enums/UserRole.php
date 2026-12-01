<?php

namespace App\Enums;

enum UserRole: string
{
    case Kepsek = 'kepsek';
    case Guru = 'guru';
    case Staff = 'staff';

    /**
     * Get the human-readable Indonesian label for the role.
     */
    public function label(): string
    {
        return match ($this) {
            self::Kepsek => 'Kepala Sekolah',
            self::Guru => 'Guru',
            self::Staff => 'Staff Sekolah',
        };
    }

    /**
     * Get the dashboard route name for the role.
     */
    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Kepsek => 'kepsek.dashboard',
            self::Guru => 'guru.dashboard',
            self::Staff => 'staff.dashboard',
        };
    }

    /**
     * Get the RBAC permissions granted to this role.
     *
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Kepsek => [
                Permission::ManageUsers,
                Permission::ManageSupervisi,
                Permission::ViewAllDocuments,
                Permission::ManageAssignments,
                Permission::ViewAllAnekdot,
                Permission::ViewAuditTrail,
            ],
            self::Guru => [
                Permission::CreateJurnalHarian,
                Permission::UploadBahanAjar,
                Permission::CreateCatatanAnekdot,
                Permission::ViewOwnPenilaian,
                Permission::SubmitPenugasanBukti,
                Permission::SubmitRekapKehadiran,
            ],
            self::Staff => [
                Permission::SubmitPenugasanBukti,
                Permission::SubmitRekapKehadiran,
            ],
        };
    }
}
