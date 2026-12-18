<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $poli_id
 * @property int|null $dokter_id
 * @property int $hari
 * @property string $jam_mulai
 * @property string $jam_selesai
 * @property bool $is_active
 */
#[Fillable(['poli_id', 'dokter_id', 'hari', 'jam_mulai', 'jam_selesai', 'is_active'])]
class JadwalPoli extends Model
{
    protected $table = 'jadwal_poli';

    protected function casts(): array
    {
        return [
            'hari' => 'integer',
            'is_active' => 'boolean',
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
     * @return BelongsTo<Dokter, $this>
     */
    public function dokter(): BelongsTo
    {
        return $this->belongsTo(Dokter::class);
    }
}
