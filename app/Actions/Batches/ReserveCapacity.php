<?php

namespace App\Actions\Batches;

use App\Models\Batch;
use App\Models\Zone;
use Illuminate\Validation\ValidationException;

class ReserveCapacity
{
    /**
     * Lock the zone, then check there is room for the plants.
     *
     * Must run inside a transaction: the lock is what stops two people filling
     * the same last places, and it is released on commit.
     */
    public function handle(int $zoneId, int $plants, ?Batch $except = null, string $field = 'plant_count'): Zone
    {
        $zone = Zone::query()->lockForUpdate()->findOrFail($zoneId);
        $free = $zone->freeCapacity($except);

        if ($plants > $free) {
            throw ValidationException::withMessages([
                $field => "{$zone->name} has room for {$free} plants, not {$plants}.",
            ]);
        }

        return $zone;
    }
}
