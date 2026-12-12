<?php

namespace App\Console\Commands;

use App\Models\DemoAccessLog;
use App\Support\Demo\FarmClock;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ShowDemoAccessLog extends Command
{
    protected $signature = 'demo:access-log {--limit=50 : How many entries to show} {--failed : Only failed logins}';

    protected $description = 'Show who opened the demo, newest first (times in Muscat)';

    public function handle(): int
    {
        $entries = DemoAccessLog::query()
            ->when($this->option('failed'), fn ($query) => $query->where('result', '!=', DemoAccessLog::GRANTED))
            ->latest('created_at')
            ->latest('id')
            ->limit(max(1, (int) $this->option('limit')))
            ->get();

        if ($entries->isEmpty()) {
            $this->info('Nobody has opened the demo yet.');

            return self::SUCCESS;
        }

        $this->table(['Time', 'IP', 'Result', 'Path', 'Device'], $entries->map(fn (DemoAccessLog $entry) => [
            FarmClock::local($entry->created_at)->format('Y-m-d H:i:s'),
            $entry->ip,
            $entry->result,
            $entry->path,
            Str::limit((string) $entry->user_agent, 70),
        ]));

        return self::SUCCESS;
    }
}
