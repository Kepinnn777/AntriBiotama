<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $poli_id
 * @property int|null $user_id
 * @property string $nama_pasien
 * @property Carbon $tanggal
 * @property int $nomor
 * @property string $status
 * @property Carbon|null $waktu_dipanggil
 * @property Carbon|null $waktu_selesai
 */
#[Fillable(['poli_id', 'user_id', 'nama_pasien', 'tanggal', 'nomor', 'status', 'waktu_dipanggil', 'waktu_selesai'])]
class Antrian extends Model
{
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'nomor' => 'integer',
            'waktu_dipanggil' => 'datetime',
            'waktu_selesai' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Poli, $this>
     */
    public function poli(): BelongsTo
    {
        return $this->belongsTo(Poli::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
