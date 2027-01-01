<?php

namespace App\Models;

use App\Support\SupelInstruments;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['jenis', 'tanggal_pelaksanaan', 'selesai', 'detail'])]
class TahapanSupel extends Model
{
    protected $table = 'tahapan_supel';

    protected function casts(): array
    {
        return [
            'tanggal_pelaksanaan' => 'date',
            'selesai' => 'boolean',
            'detail' => 'encrypted:array',
        ];
    }

    public function status(): string
    {
        return $this->selesai ? 'Selesai' : ($this->exists ? 'Draf' : 'Belum dimulai');
    }

    /** @return array{sp: int, sm: int, nilai: float} */
    public function result(): array
    {
        return SupelInstruments::calculateScore($this->detail['scores'] ?? [], SupelInstruments::COUNTS[$this->jenis]);
    }
}
