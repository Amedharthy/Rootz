<?php

namespace Tests\Feature\Demo;

use App\Models\Invoice;
use App\Models\Order;
use App\Models\Variety;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsesDemo;
use Tests\TestCase;

class ClientPortalTest extends TestCase
{
    use RefreshDatabase;
    use UsesDemo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedDemo();
        $this->asGuest();
    }

    /** @param  array<int, mixed>  $kilograms */
    private function order(array $kilograms)
    {
        return $this->post('/client/orders', ['items' => Variety::orderBy('id')->pluck('id')
            ->map(fn (int $id, int $index) => ['variety_id' => $id, 'kg' => $kilograms[$index]])->all()]);
    }

    public function test_it_shows_one_client_and_no_other(): void
    {
        $response = $this->get('/client')->assertOk();
        $props = $this->props($response);

        $this->assertSame('Hotel Kitchen A', $props['client']['name']);
        $this->assertSame('RZ-26-0142', $props['batch']['code']);
        $this->assertSame(['RZ-26-0145', 'RZ-26-0142', 'RZ-26-0138', 'RZ-26-0134'], array_column($props['records'], 'code'));

        foreach (['Café B', 'Burger Kitchen C', 'Bistro D'] as $other) {
            $this->assertStringNotContainsString($other, json_encode($props, JSON_UNESCAPED_UNICODE));
        }
    }

    public function test_seeded_totals_match_their_items(): void
    {
        foreach (Order::with('items')->get() as $order) {
            $this->assertSame($order->total_baisa, $order->items->sum(fn ($item) => $item->kg * $item->unit_price_baisa));
        }

        foreach (Invoice::with('order')->get() as $invoice) {
            $this->assertSame($invoice->order->total_baisa, $invoice->amount_baisa);
        }
    }

    public function test_an_order_is_priced_by_the_server(): void
    {
        $this->order([2, 3])->assertRedirect('/client')->assertSessionHas('order.number', 'ORD-1058');

        // 2 kg x 3.000 + 3 kg x 2.900 OMR
        $this->assertSame(14700, Order::where('number', 'ORD-1058')->value('total_baisa'));

        $this->order([1, 0])->assertSessionHas('order.number', 'ORD-1059');
        $this->assertCount(1, Order::where('number', 'ORD-1059')->first()->items);
    }

    public function test_bad_orders_are_refused(): void
    {
        foreach ([[0, 0], [-1, 5], [1.5, 0], [101, 0], ['lots', 0]] as $kilograms) {
            $this->order($kilograms)->assertSessionHasErrors();
        }

        $this->post('/client/orders', ['items' => 'lettuce'])->assertSessionHasErrors('items');
        $this->assertSame(6, Order::count());
    }
}
