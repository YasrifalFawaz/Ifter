<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArsipVersi extends Model
{
    protected $table = 'arsip_versi';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ArsipFinalisasiDetail::class, 'arsip_versi_id');
    }

    public function arsip(): BelongsTo
    {
        return $this->belongsTo(Arsip::class);
    }
}
