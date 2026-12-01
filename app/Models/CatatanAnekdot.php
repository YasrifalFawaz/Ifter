<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['guru_id', 'tanggal', 'nama_siswa', 'kelas', 'uraian_kejadian', 'tindak_lanjut'])]
class CatatanAnekdot extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'catatan_anekdot';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'uraian_kejadian' => 'encrypted',
            'tindak_lanjut' => 'encrypted',
        ];
    }

    /**
     * Get the teacher who created the anecdotal record.
     *
     * @return BelongsTo<User, $this>
     */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }
}
