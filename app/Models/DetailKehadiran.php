<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tanggal', 'jam_datang', 'jam_pulang', 'status', 'kode_pagi', 'kode_pulang', 'terlambat_detik', 'pulang_cepat_detik'])]
class DetailKehadiran extends Model
{
    protected $table = 'detail_kehadiran';

    public function rekapKehadiran(): BelongsTo
    {
        return $this->belongsTo(RekapKehadiran::class);
    }
}
