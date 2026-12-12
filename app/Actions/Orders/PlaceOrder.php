<?php

namespace App\Actions\Orders;

use App\Models\Client;
use App\Models\Order;
use App\Models\Variety;
use App\Support\Demo\DeliverySchedule;
use App\Support\Demo\FarmClock;
use Illuminate\Support\Facades\DB;

class PlaceOrder
{
    private const FIRST_NUMBER = 1001;

    /**
     * Prices come from the database, never from the form.
     *
     * @param  array<int, int>  $kilograms  Whole kilograms, keyed by variety id.
     */
    public function handle(Client $client, array $kilograms): Order
    {
        return DB::transaction(function () use ($client, $kilograms) {
            // Serialises order numbers. The portal only ever orders as one client.
            Client::query()->lockForUpdate()->findOrFail($client->id);

            $items = Variety::query()->whereKey(array_keys($kilograms))->orderBy('id')->get()
                ->filter(fn (Variety $variety) => $kilograms[$variety->id] > 0)
                ->map(fn (Variety $variety) => [
                    'variety_id' => $variety->id,
                    'kg' => $kilograms[$variety->id],
                    'unit_price_baisa' => $variety->price_baisa_per_kg,
                ]);

            $latest = Order::query()->orderByDesc('id')->value('number');

            $order = Order::create([
                'number' => 'ORD-'.($latest ? (int) substr($latest, 4) + 1 : self::FIRST_NUMBER),
                'client_id' => $client->id,
                'status' => Order::SCHEDULED,
                'delivery_date' => DeliverySchedule::nextAfter(FarmClock::today())->toDateString(),
                'total_baisa' => $items->sum(fn (array $item) => $item['kg'] * $item['unit_price_baisa']),
            ]);

            $order->items()->createMany($items);

            return $order;
        }, attempts: 3);
    }
}
