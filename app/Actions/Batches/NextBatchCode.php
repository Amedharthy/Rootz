<?php

namespace App\Actions\Batches;

use App\Support\Demo\FarmClock;
use Illuminate\Support\Facades\DB;

class NextBatchCode
{
    /**
     * RZ-YY-NNNN: the year in Muscat, then a number that restarts every year.
     *
     * Must run inside a transaction. The row lock makes a second caller wait for
     * the first to commit, so a number is never issued twice.
     */
    public function handle(): string
    {
        $year = FarmClock::now()->year;

        DB::table('batch_sequences')->insertOrIgnore(['year' => $year, 'last_number' => 0]);

        $number = DB::table('batch_sequences')->where('year', $year)->lockForUpdate()->value('last_number') + 1;

        DB::table('batch_sequences')->where('year', $year)->update(['last_number' => $number]);

        return sprintf('RZ-%02d-%04d', $year % 100, $number);
    }
}
