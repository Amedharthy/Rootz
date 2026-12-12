<?php

namespace App\Models;

use App\Enums\BatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Zone extends Model
{
    public const CHANNEL = 'channel';

    public const NURSERY = 'nursery';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['capacity' => 'integer'];
    }

    public function farm(): BelongsTo
    {
        return $this->belongsTo(Farm::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function readings(): HasMany
    {
        return $this->hasMany(SensorReading::class);
    }

    public function isChannel(): bool
    {
        return $this->kind === self::CHANNEL;
    }

    /**
     * Places left, optionally ignoring one batch that is being edited or moved.
     *
     * Only trustworthy for a write while the zone row is locked -- see
     * App\Actions\Batches\ReserveCapacity.
     */
    public function freeCapacity(?Batch $except = null): int
    {
        $used = $this->batches()
            ->whereIn('status', BatchStatus::active())
            ->when($except, fn ($query) => $query->whereKeyNot($except->getKey()))
            ->sum('plant_count');

        return max(0, $this->capacity - (int) $used);
    }
}
