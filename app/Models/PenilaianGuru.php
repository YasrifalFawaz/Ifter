<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'guru_id',
    'jadwal_supervisi_id',
    'mapel',
    'nilai_perencanaan',
    'nilai_proses',
    'nilai_penilaian',
    'skor_perencanaan',
    'skor_proses',
    'skor_penilaian',
    'nilai_bahan_ajar',
    'nilai_kbm',
    'nilai_kehadiran',
    'nilai_tambahan',
    'catatan_kepsek',
    'detail_perencanaan',
    'detail_proses',
    'detail_penilaian',
])]
class PenilaianGuru extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'penilaian_guru';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nilai_perencanaan' => 'decimal:2',
            'nilai_proses' => 'decimal:2',
            'nilai_penilaian' => 'decimal:2',
            'skor_perencanaan' => 'integer',
            'skor_proses' => 'integer',
            'skor_penilaian' => 'integer',
            'nilai_bahan_ajar' => 'decimal:2',
            'nilai_kbm' => 'decimal:2',
            'nilai_kehadiran' => 'decimal:2',
            'nilai_tambahan' => 'decimal:2',
            'catatan_kepsek' => 'encrypted',
            'detail_perencanaan' => 'array',
            'detail_proses' => 'array',
            'detail_penilaian' => 'array',
        ];
    }

    /**
     * Get the teacher being evaluated.
     *
     * @return BelongsTo<User, $this>
     */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    /**
     * Get the supervision schedule associated with this evaluation.
     *
     * @return BelongsTo<JadwalSupervisi, $this>
     */
    public function jadwalSupervisi(): BelongsTo
    {
        return $this->belongsTo(JadwalSupervisi::class, 'jadwal_supervisi_id');
    }
}
