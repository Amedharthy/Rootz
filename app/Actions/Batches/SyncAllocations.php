<?php

namespace App\Actions\Batches;

use App\Models\Batch;

class SyncAllocations
{
    /**
     * Replace the client split. Whatever is not promised to a client is buffer,
     * so the buffer is never stored.
     *
     * @param  list<array{client_id: int, percent: int}>  $allocations
     */
    public function handle(Batch $batch, array $allocations): void
    {
        $batch->allocations()->delete();

        $batch->allocations()->createMany(
            collect($allocations)
                ->filter(fn (array $allocation) => $allocation['percent'] > 0)
                ->map(fn (array $allocation) => ['client_id' => $allocation['client_id'], 'percent' => $allocation['percent']])
                ->all()
        );

        $batch->unsetRelation('allocations');
    }
}
