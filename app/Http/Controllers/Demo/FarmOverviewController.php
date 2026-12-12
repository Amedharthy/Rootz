<?php

namespace App\Http\Controllers\Demo;

use App\Enums\BatchStatus;
use App\Enums\Metric;
use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Batch;
use App\Models\BatchEvent;
use App\Models\Farm;
use App\Models\Zone;
use App\Support\Demo\BatchPresenter;
use App\Support\Demo\ReadingSeries;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class FarmOverviewController extends Controller
{
    private const EVENTS_PER_ZONE = 6;

    public function show(): Response
    {
        $farm = Farm::with('zones')->firstOrFail();

        $batches = Batch::with(BatchPresenter::SUMMARY_RELATIONS)
            ->whereIn('status', BatchStatus::active())
            ->orderBy('sown_at')
            ->get()
            ->groupBy('zone_id');

        return Inertia::render('farm/overview', [
            'farm' => $farm->name,
            'metrics' => Metric::definitions(),
            'alert' => BatchPresenter::alert(Alert::with(['zone', 'batch'])->latest('opened_at')->first()),
            'zones' => $farm->zones->map(fn (Zone $zone) => $this->zone($zone, $batches->get($zone->id, collect())))->all(),
        ]);
    }

    /** @return array<string, mixed> */
    private function zone(Zone $zone, $batches): array
    {
        $readings = $zone->readings()
            ->whereBetween('recorded_at', [now()->subWeek(), now()])
            ->orderBy('recorded_at')
            ->get();

        return [
            'name' => $zone->name,
            'capacity' => $zone->capacity,
            'planted' => (int) $batches->sum('plant_count'),
            'batches' => $batches->map(BatchPresenter::summary(...))->values()->all(),
            'latest' => $readings->last()?->only(array_column(Metric::cases(), 'value')),
            'day' => ReadingSeries::lastDay($readings),
            'week' => ReadingSeries::lastWeek($readings),
            'events' => BatchEvent::with('batch:id,code')
                ->whereIn('batch_id', $batches->modelKeys())
                ->where('occurred_at', '<=', now())
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->limit(self::EVENTS_PER_ZONE)
                ->get()
                ->map(fn (BatchEvent $event) => [...BatchPresenter::event($event), 'batch' => $event->batch->code])
                ->all(),
        ];
    }

    public function acknowledge(int $alert): RedirectResponse
    {
        // No 404 for an unknown id: the nightly reset renumbers alerts, and a
        // page left open overnight should simply refresh to the new one.
        Alert::whereKey($alert)->whereNull('acknowledged_at')->update(['acknowledged_at' => now()]);

        return back(fallback: '/farm');
    }
}
