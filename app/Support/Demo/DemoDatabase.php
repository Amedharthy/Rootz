<?php

namespace App\Support\Demo;

use App\Models\Farm;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;

class DemoDatabase
{
    /**
     * Children before parents. `demo_access_logs` is deliberately missing: the
     * record of who opened the demo outlives the data they saw.
     */
    private const TABLES = [
        'invoices', 'order_items', 'orders', 'alerts', 'sensor_readings', 'harvest_records',
        'batch_events', 'batch_allocations', 'batch_placements', 'batches', 'batch_sequences',
        'clients', 'seed_varieties', 'varieties', 'zones', 'farms',
    ];

    public static function isEmpty(): bool
    {
        return Farm::query()->doesntExist();
    }

    /** One transaction, so a visitor never catches the demo half empty. */
    public static function reset(): void
    {
        DB::transaction(function () {
            foreach (self::TABLES as $table) {
                DB::table($table)->delete();
            }

            app(DemoSeeder::class)->run();
        });
    }

    /** The name is the last line of defence against wiping a real database. */
    public static function isDisposable(): bool
    {
        $name = (string) config('database.connections.'.config('database.default').'.database');

        return str_ends_with(pathinfo($name, PATHINFO_FILENAME), '_demo');
    }
}
