<?php

namespace App\Models;

use App\Enums\BatchStatus;
use App\Support\Demo\FarmClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class Batch extends Model
{
    public const CODE_PATTERN = 'RZ-\d{2}-\d{4,6}';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'sown_at' => 'immutable_datetime',
            'plant_count' => 'integer',
            'status' => BatchStatus::class,
        ];
    }

    public function variety(): BelongsTo
    {
        return $this->belongsTo(Variety::class);
    }

    public function seedVariety(): BelongsTo
    {
        return $this->belongsTo(SeedVariety::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function placements(): HasMany
    {
        return $this->hasMany(BatchPlacement::class)->orderBy('from_at')->orderBy('id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(BatchAllocation::class)->orderByDesc('percent')->orderBy('id');
    }

    /**
     * What has happened so far. The seeder also writes tomorrow's routine
     * checks, so the log keeps moving between nightly resets.
     */
    public function events(): HasMany
    {
        return $this->hasMany(BatchEvent::class)->where('occurred_at', '<=', now())->orderByDesc('occurred_at')->orderByDesc('id');
    }

    public function harvest(): HasOne
    {
        return $this->hasOne(HarvestRecord::class);
    }

    public function isLocked(): bool
    {
        return in_array($this->code, config('demo.locked_batches'), true);
    }

    public function isEditable(): bool
    {
        return ! $this->isLocked() && $this->status->occupiesSpace();
    }

    /** Moving the sowing date later would rewrite a history that already happened. */
    public function canChangeSowingDate(): bool
    {
        return $this->isEditable() && in_array($this->status, [BatchStatus::Seeded, BatchStatus::Nursery], true);
    }

    public function expectedHarvestAt(): CarbonImmutable
    {
        return $this->sown_at->addDays(config('demo.cycle_days'));
    }

    /** Days since sowing: capped at the cycle length, and stopped by the harvest. */
    public function day(): int
    {
        $until = $this->harvest?->harvested_at ?? now();

        return max(0, min(config('demo.cycle_days'), FarmClock::daysBetween($this->sown_at, $until)));
    }

    public function bufferPercent(): int
    {
        return 100 - (int) $this->allocations->sum('percent');
    }

    /**
     * Readings from wherever the batch was standing at the time, so its history
     * stays correct after a transplant.
     *
     * @return Collection<int, SensorReading>
     */
    public function readings(): Collection
    {
        return $this->placements->flatMap(
            fn (BatchPlacement $placement) => SensorReading::query()
                ->where('zone_id', $placement->zone_id)
                ->where('recorded_at', '>=', $placement->from_at)
                ->where('recorded_at', $placement->to_at ? '<' : '<=', $placement->to_at ?? now())
                ->orderBy('recorded_at')
                ->get()
        )->values();
    }
}
