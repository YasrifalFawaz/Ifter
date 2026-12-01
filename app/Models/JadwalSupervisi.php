<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['guru_id', 'kelas', 'tanggal_supervisi', 'semester', 'tahun_ajaran'])]
class JadwalSupervisi extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'jadwal_supervisi';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_supervisi' => 'datetime',
        ];
    }

    /**
     * Get the teacher scheduled for supervision.
     *
     * @return BelongsTo<User, $this>
     */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    /**
     * Get the evaluation for this supervision schedule.
     *
     * @return HasOne<PenilaianGuru, $this>
     */
    public function penilaian(): HasOne
    {
        return $this->hasOne(PenilaianGuru::class, 'jadwal_supervisi_id');
    }
}
