<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Arsip extends Model
{
    public const CATEGORIES = ['kehadiran' => 'Kehadiran', 'penugasan' => 'Penugasan', 'supel' => 'Hasil Supel', 'jurnal' => 'Jurnal Harian', 'bahan' => 'Bahan Ajar', 'jadwal' => 'Jadwal Supervisi'];

    protected $table = 'arsip';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['filter_laporan' => 'array'];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ArsipVersi::class, 'arsip_id');
    }

    public function latestVersion(): HasOne
    {
        return $this->hasOne(ArsipVersi::class, 'arsip_id')->latestOfMany('versi');
    }
}
