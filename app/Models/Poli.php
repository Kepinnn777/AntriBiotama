<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property bool $is_active
 */
#[Fillable(['name', 'slug', 'description', 'is_active'])]
class Poli extends Model
{
    /**
     * @return HasMany<Dokter, $this>
     */
    public function dokters(): HasMany
    {
        return $this->hasMany(Dokter::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function kepalaPoli(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * @return HasMany<JadwalPoli, $this>
     */
    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalPoli::class);
    }

    /**
     * @return HasMany<Antrian, $this>
     */
    public function antrians(): HasMany
    {
        return $this->hasMany(Antrian::class);
    }
}
