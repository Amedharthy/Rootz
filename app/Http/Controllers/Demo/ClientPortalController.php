<?php

namespace App\Http\Controllers\Demo;

use App\Actions\Orders\PlaceOrder;
use App\Enums\BatchStatus;
use App\Enums\Metric;
use App\Http\Controllers\Controller;
use App\Http\Requests\Demo\StoreOrderRequest;
use App\Models\Batch;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SensorReading;
use App\Models\Variety;
use App\Support\Demo\BatchPresenter;
use App\Support\Demo\DeliverySchedule;
use App\Support\Demo\FarmClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class ClientPortalController extends Controller
{
    /** The demo has one shared login, so the portal always shows one client. */
    private const DEMO_ACCOUNT = 'HK-101';

    public function show(): Response
    {
        $client = $this->client();
        $batches = $this->batchesFor($client);
        $orders = $client->orders()->with('items.variety')->orderByDesc('delivery_date')->orderByDesc('id')->get();

        $nextDelivery = $orders
            ->where('status', Order::SCHEDULED)
            ->filter(fn (Order $order) => FarmClock::daysBetween(FarmClock::now(), $order->delivery_date) >= 0)
            ->last();

        return Inertia::render('client/portal', [
            'client' => ['name' => $client->name, 'account' => $client->account_code],
            'today' => FarmClock::now()->format('l, j F Y'),
            'nextDelivery' => $nextDelivery ? [
                'date' => FarmClock::date($nextDelivery->delivery_date),
                'relative' => FarmClock::relativeDay($nextDelivery->delivery_date),
            ] : null,
            'nextRun' => FarmClock::date(DeliverySchedule::nextAfter(FarmClock::today())),
            'batch' => $this->featuredBatch($batches),
            'varieties' => Variety::orderBy('id')->get()->map(fn (Variety $variety) => [
                'id' => $variety->id,
                'name' => $variety->name,
                'priceBaisa' => $variety->price_baisa_per_kg,
            ]),
            'orders' => $orders->map(fn (Order $order) => [
                'number' => $order->number,
                'date' => FarmClock::date($order->delivery_date),
                'items' => $order->items->map(fn (OrderItem $item) => "{$item->kg} kg {$item->variety->name}")->join(', '),
                'totalBaisa' => $order->total_baisa,
                'status' => $order->status,
            ]),
            'invoices' => Invoice::with('order:id,number')
                ->whereIn('order_id', $orders->modelKeys())
                ->orderByDesc('issued_at')
                ->orderByDesc('id')
                ->get()
                ->map(fn (Invoice $invoice) => [
                    'number' => $invoice->number,
                    'order' => $invoice->order->number,
                    'date' => FarmClock::date($invoice->issued_at),
                    'amountBaisa' => $invoice->amount_baisa,
                    'status' => $invoice->status,
                ]),
            'records' => $batches->map(fn (Batch $batch) => [
                'code' => $batch->code,
                'variety' => $batch->variety->name,
                'meta' => $batch->status->occupiesSpace()
                    ? "{$batch->status->label()} · day {$batch->day()} of ".config('demo.cycle_days')
                    : "{$batch->status->label()} · harvested ".FarmClock::relativeDay($batch->harvest->harvested_at),
            ])->values(),
        ]);
    }

    public function order(StoreOrderRequest $request, PlaceOrder $placeOrder): RedirectResponse
    {
        $order = $placeOrder->handle($this->client(), $request->kilograms());

        return redirect('/client')->with('order', [
            'number' => $order->number,
            'totalBaisa' => $order->total_baisa,
            'delivery' => FarmClock::date($order->delivery_date),
        ]);
    }

    private function client(): Client
    {
        return Client::where('account_code', self::DEMO_ACCOUNT)->firstOrFail();
    }

    /** @return Collection<int, Batch> */
    private function batchesFor(Client $client): Collection
    {
        return Batch::with(BatchPresenter::SUMMARY_RELATIONS)
            ->whereHas('allocations', fn ($query) => $query->where('client_id', $client->id))
            ->orderByDesc('sown_at')
            ->get();
    }

    /**
     * The batch on the main card: whichever is mid-growth, oldest first.
     *
     * @param  Collection<int, Batch>  $batches
     * @return array<string, mixed>|null
     */
    private function featuredBatch(Collection $batches): ?array
    {
        $active = $batches->filter(fn (Batch $batch) => $batch->status->occupiesSpace());
        $batch = $active->where('status', BatchStatus::Growing)->last() ?? $active->last();

        if (! $batch) {
            return null;
        }

        $latest = SensorReading::where('zone_id', $batch->zone_id)
            ->where('recorded_at', '<=', now())
            ->latest('recorded_at')
            ->first();

        // Named fields only: this client must not see who else shares the batch.
        $summary = collect(BatchPresenter::summary($batch))->only([
            'code', 'variety', 'zone', 'day', 'cycleDays', 'progress', 'statusLabel',
            'sown', 'sownRelative', 'harvest', 'harvestRelative',
        ]);

        return [
            ...$summary,
            'readings' => array_map(fn (Metric $metric) => [
                ...$metric->toArray(),
                'value' => $latest ? number_format($latest->{$metric->value}, $metric->decimals()) : '—',
            ], Metric::cases()),
        ];
    }
}
