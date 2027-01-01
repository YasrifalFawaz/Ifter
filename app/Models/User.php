<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'role', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Send the password reset notification in Indonesian.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * Determine whether the user holds the given RBAC permission.
     */
    public function hasPermission(Permission $permission): bool
    {
        return in_array($permission, $this->role->permissions(), true);
    }

    /**
     * Get the daily journal entries created by this teacher.
     *
     * @return HasMany<JurnalHarianGuru, $this>
     */
    public function jurnalHarian(): HasMany
    {
        return $this->hasMany(JurnalHarianGuru::class, 'guru_id');
    }

    /**
     * Get the teaching materials uploaded by this teacher.
     *
     * @return HasMany<BahanAjar, $this>
     */
    public function bahanAjar(): HasMany
    {
        return $this->hasMany(BahanAjar::class, 'guru_id');
    }

    /**
     * Get the supervision schedules for this teacher.
     *
     * @return HasMany<JadwalSupervisi, $this>
     */
    public function jadwalSupervisi(): HasMany
    {
        return $this->hasMany(JadwalSupervisi::class, 'guru_id');
    }

    /**
     * Get the formal evaluations for this teacher.
     *
     * @return HasMany<PenilaianGuru, $this>
     */
    public function penilaianGuru(): HasMany
    {
        return $this->hasMany(PenilaianGuru::class, 'guru_id');
    }

    /**
     * Get the assignments received by this user.
     *
     * @return HasMany<PenugasanKegiatan, $this>
     */
    public function penugasanDiterima(): HasMany
    {
        return $this->hasMany(PenugasanKegiatan::class, 'penerima_id');
    }

    /**
     * Get the assignments given by this user.
     *
     * @return HasMany<PenugasanKegiatan, $this>
     */
    public function penugasanDiberikan(): HasMany
    {
        return $this->hasMany(PenugasanKegiatan::class, 'pemberi_id');
    }

    /**
     * Get the monthly attendance summaries submitted by this user.
     *
     * @return HasMany<RekapKehadiran, $this>
     */
    public function rekapKehadiran(): HasMany
    {
        return $this->hasMany(RekapKehadiran::class, 'user_id');
    }

    /**
     * Get the anecdotal records created by this teacher.
     *
     * @return HasMany<CatatanAnekdot, $this>
     */
    public function catatanAnekdot(): HasMany
    {
        return $this->hasMany(CatatanAnekdot::class, 'guru_id');
    }
}
