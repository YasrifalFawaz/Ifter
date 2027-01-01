<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'periode_bulan', 'tahun', 'hadir', 'izin', 'sakit', 'alpha', 'catatan', 'hari_kerja', 'file_pdf', 'persentase_kehadiran', 'terlambat_detik', 'pulang_cepat_detik', 'kategori_absensi'])]
class RekapKehadiran extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rekap_kehadiran';

    protected function casts(): array
    {
        return ['kategori_absensi' => 'array'];
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailKehadiran::class)->orderBy('tanggal');
    }

    /**
     * Get the user who submitted the monthly attendance summary.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
