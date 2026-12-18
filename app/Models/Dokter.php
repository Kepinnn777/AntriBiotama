<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $poli_id
 * @property string $name
 * @property string|null $specialty
 * @property string|null $phone
 * @property bool $is_active
 */
#[Fillable(['poli_id', 'name', 'specialty', 'phone', 'is_active'])]
class Dokter extends Model
{
    /**
     * @return BelongsTo<Poli, $this>
     */
    public function poli(): BelongsTo
    {
        return $this->belongsTo(Poli::class);
    }

    /**
     * @return HasMany<JadwalPoli, $this>
     */
    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalPoli::class);
    }
}
