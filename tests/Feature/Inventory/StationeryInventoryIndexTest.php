<?php

namespace Tests\Feature\Inventory;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Stationery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StationeryInventoryIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_stationery_inventory_shows_purchased_quantity_separately_from_current_stock(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $item = Stationery::query()->create([
            'code' => 'ST-PUR',
            'name' => 'Purchased Marker',
            'purchase_price' => 2,
            'sale_price' => 4,
            'quantity' => 7,
            'sold_quantity' => 3,
        ]);

        $purchase = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 20,
            'total' => 20,
            'remaining' => 0,
            'date' => '2026-04-13 09:00:00',
            'user_id' => $admin->id,
        ]);

        InvoiceItem::query()->create([
            'invoice_id' => $purchase->id,
            'item_type' => 'stationery',
            'item_id' => $item->id,
            'quantity' => 10,
            'purchase_price' => 2,
            'sale_price' => 4,
        ]);

        $response = $this->actingAs($admin)->get(route('stationeries.index'));

        $response->assertOk();
        $response->assertSee('Purchased Qty');
        $response->assertSee('Current Stock');
        $response->assertSee('Purchased Marker');
        $response->assertSee('data-purchased-qty="10"', false);
        $response->assertSee('data-current-stock="10"', false);
    }
}
