<?php

namespace App\Console\Commands;

use App\Support\Demo\DemoDatabase;
use Illuminate\Console\Command;

class ResetDemo extends Command
{
    protected $signature = 'demo:reset {--if-empty : Only seed a database that has no demo data yet}';

    protected $description = 'Replace all demo data with a clean copy anchored to today';

    public function handle(): int
    {
        // The public QR page shares this data, so it keeps the reset alive too.
        // Otherwise a printed code would show a batch ageing past its harvest.
        if (! config('demo.enabled') && ! config('demo.public_batch_enabled')) {
            $this->error('The demo is switched off. Nothing was changed.');

            return self::FAILURE;
        }

        if (! DemoDatabase::isDisposable()) {
            $this->error('Refusing to reset: the database name does not end in "_demo".');

            return self::FAILURE;
        }

        if ($this->option('if-empty') && ! DemoDatabase::isEmpty()) {
            $this->info('Demo data is already there. Nothing was changed.');

            return self::SUCCESS;
        }

        DemoDatabase::reset();

        $this->info('Demo data reset.');

        return self::SUCCESS;
    }
}
