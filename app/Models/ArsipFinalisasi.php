<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArsipFinalisasi extends Model
{
    protected $table = 'arsip_finalisasi';

    protected $guarded = ['id'];

    public function details(): HasMany
    {
        return $this->hasMany(ArsipFinalisasiDetail::class, 'arsip_finalisasi_id');
    }

    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(ArsipVersi::class, 'arsip_finalisasi_detail', 'arsip_finalisasi_id', 'arsip_versi_id')->withPivot('lokasi_zip')->withTimestamps();
    }
}
