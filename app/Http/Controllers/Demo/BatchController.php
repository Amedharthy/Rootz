<?php

namespace App\Http\Controllers\Demo;

use App\Actions\Batches\AdvanceBatch;
use App\Actions\Batches\CreateBatch;
use App\Actions\Batches\UpdateBatch;
use App\Enums\BatchStatus;
use App\Enums\Metric;
use App\Http\Controllers\Controller;
use App\Http\Requests\Demo\AdvanceBatchRequest;
use App\Http\Requests\Demo\StoreBatchRequest;
use App\Http\Requests\Demo\UpdateBatchRequest;
use App\Models\Batch;
use App\Models\Client;
use App\Models\SeedVariety;
use App\Models\Variety;
use App\Models\Zone;
use App\Support\Demo\BatchPresenter;
use App\Support\Demo\BatchQrCode;
use App\Support\Demo\FarmClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class BatchController extends Controller
{
    /** Share promised to contracted clients on a new batch; the rest is buffer. */
    private const DEFAULT_CLIENT_PERCENT = 75;

    public function index(Request $request): Response
    {
        $status = BatchStatus::tryFrom((string) $request->query('status'));

        $counts = Batch::query()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('farm/batches/index', [
            'batches' => Batch::with(BatchPresenter::SUMMARY_RELATIONS)
                ->when($status, fn ($query) => $query->where('status', $status))
                ->orderByDesc('sown_at')
                ->orderByDesc('id')
                ->get()
                ->map(BatchPresenter::summary(...)),
            'filter' => $status?->value,
            'total' => (int) $counts->sum(),
            'statuses' => array_map(fn (array $option) => [...$option, 'count' => (int) ($counts[$option['value']] ?? 0)], BatchStatus::options()),
        ]);
    }

    public function create(): Response
    {
        $clients = $this->clientOptions();

        return Inertia::render('farm/batches/create', [
            'varieties' => Variety::orderBy('id')->get(['id', 'name']),
            'seedVarieties' => SeedVariety::orderBy('id')->get(['id', 'name']),
            'zones' => $this->zoneOptions(),
            'clients' => $clients,
            'cycleDays' => config('demo.cycle_days'),
            'now' => FarmClock::now()->format('Y-m-d\TH:i'),
            'defaultAllocations' => array_map(fn (array $client, int $index) => [
                'client_id' => $client['id'],
                'percent' => $index === 0 ? self::DEFAULT_CLIENT_PERCENT : 0,
            ], $clients, array_keys($clients)),
        ]);
    }

    public function store(StoreBatchRequest $request, CreateBatch $createBatch): RedirectResponse
    {
        $batch = $createBatch->handle($request->batchData());

        return redirect("/farm/batches/{$batch->code}")->with('message', "{$batch->code} created.");
    }

    public function show(string $code): Response
    {
        $batch = $this->find($code)->load([...BatchPresenter::SUMMARY_RELATIONS, 'seedVariety', 'placements.zone', 'events']);

        return Inertia::render('farm/batches/show', [
            'batch' => BatchPresenter::detail($batch),
            'metrics' => Metric::definitions(),
            'channels' => array_values(array_filter($this->zoneOptions($batch), fn (array $zone) => $zone['isChannel'])),
        ]);
    }

    public function edit(string $code): Response|RedirectResponse
    {
        $batch = $this->find($code)->load(['allocations', 'variety', 'seedVariety', 'zone']);

        if (! $batch->isEditable()) {
            return redirect("/farm/batches/{$batch->code}");
        }

        $clients = $this->clientOptions();
        $percents = $batch->allocations->pluck('percent', 'client_id');

        return Inertia::render('farm/batches/edit', [
            'batch' => [
                'code' => $batch->code,
                'variety' => $batch->variety->name,
                'seedVariety' => $batch->seedVariety->name,
                'zone' => $batch->zone->name,
                'freeCapacity' => $batch->zone->freeCapacity($batch),
                'seed_lot' => $batch->seed_lot,
                'plant_count' => $batch->plant_count,
                'sown_at' => FarmClock::local($batch->sown_at)->format('Y-m-d\TH:i'),
                'canChangeSowingDate' => $batch->canChangeSowingDate(),
                'notes' => $batch->notes ?? '',
                'allocations' => array_map(fn (array $client) => [
                    'client_id' => $client['id'],
                    'percent' => (int) ($percents[$client['id']] ?? 0),
                ], $clients),
            ],
            'clients' => $clients,
            'cycleDays' => config('demo.cycle_days'),
            'now' => FarmClock::now()->format('Y-m-d\TH:i'),
        ]);
    }

    public function update(UpdateBatchRequest $request, string $code, UpdateBatch $updateBatch): RedirectResponse
    {
        $batch = $updateBatch->handle($this->find($code), $request->batchData());

        return redirect("/farm/batches/{$batch->code}")->with('message', 'Changes saved.');
    }

    public function advance(AdvanceBatchRequest $request, string $code, AdvanceBatch $advanceBatch): RedirectResponse
    {
        $batch = $advanceBatch->handle($this->find($code), $request->stage(), $request->details());

        return redirect("/farm/batches/{$batch->code}")->with('message', "{$batch->code} is now {$batch->status->label()}.");
    }

    public function qr(Request $request, string $code): HttpResponse
    {
        $batch = $this->find($code);
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response(BatchQrCode::svg($batch->code), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => "{$disposition}; filename=\"{$batch->code}-qr.svg\"",
        ]);
    }

    private function find(string $code): Batch
    {
        return Batch::where('code', $code)->firstOrFail();
    }

    /** @return list<array{id: int, name: string}> */
    private function clientOptions(): array
    {
        return Client::where('is_contracted', true)->orderBy('id')->get(['id', 'name'])->toArray();
    }

    /** @return list<array<string, mixed>> */
    private function zoneOptions(?Batch $except = null): array
    {
        return Zone::orderBy('id')->get()->map(fn (Zone $zone) => [
            'id' => $zone->id,
            'name' => $zone->name,
            'isChannel' => $zone->isChannel(),
            'capacity' => $zone->capacity,
            'free' => $zone->freeCapacity($except),
        ])->all();
    }
}
