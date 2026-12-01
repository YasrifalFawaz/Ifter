<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'periode_bulan', 'tahun', 'hadir', 'izin', 'sakit', 'alpha', 'catatan'])]
class RekapKehadiran extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'rekap_kehadiran';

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
