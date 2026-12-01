<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['penerima_id', 'pemberi_id', 'jenis', 'deskripsi', 'bukti_url', 'feedback_kepsek'])]
class PenugasanKegiatan extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'penugasan_kegiatan';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'feedback_kepsek' => 'encrypted',
        ];
    }

    /**
     * Get the user who received the assignment.
     *
     * @return BelongsTo<User, $this>
     */
    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penerima_id');
    }

    /**
     * Get the user who gave the assignment.
     *
     * @return BelongsTo<User, $this>
     */
    public function pemberi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemberi_id');
    }
}
