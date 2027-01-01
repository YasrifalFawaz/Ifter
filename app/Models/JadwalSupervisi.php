<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

#[Fillable(['guru_id', 'kelas', 'tanggal_supervisi', 'tanggal_proses', 'tanggal_penilaian', 'semester', 'tahun_ajaran'])]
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
            'tanggal_proses' => 'datetime',
            'tanggal_penilaian' => 'datetime',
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

    /** @return HasMany<TahapanSupel, $this> */
    public function tahapan(): HasMany
    {
        return $this->hasMany(TahapanSupel::class, 'jadwal_supervisi_id');
    }

    public function tanggalTahap(string $jenis): ?Carbon
    {
        if ($this->tanggal_proses === null && $this->tanggal_penilaian === null) {
            $legacyDate = $this->tahapan->firstWhere('jenis', $jenis)?->tanggal_pelaksanaan;
            if ($legacyDate && ($jenis !== 'perencanaan' || ! $legacyDate->isSameDay($this->tanggal_supervisi))) {
                return $legacyDate;
            }
        }

        return match ($jenis) {
            'perencanaan' => $this->tanggal_supervisi,
            'proses' => $this->tanggal_proses,
            'penilaian' => $this->tanggal_penilaian,
        };
    }

    public function tahap(string $jenis): TahapanSupel
    {
        $stage = $this->tahapan->firstWhere('jenis', $jenis);
        if ($stage) {
            return $stage;
        }

        $result = $this->penilaian;

        return new TahapanSupel([
            'jenis' => $jenis,
            'selesai' => $result !== null,
            'detail' => $result?->{'detail_'.$jenis} ?? [],
        ]);
    }
}
