<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArsipFinalisasiDetail extends Model
{
    protected $table = 'arsip_finalisasi_detail';

    protected $guarded = ['id'];

    public function finalisasi(): BelongsTo
    {
        return $this->belongsTo(ArsipFinalisasi::class, 'arsip_finalisasi_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ArsipVersi::class, 'arsip_versi_id');
    }
}
