<?php

namespace Tests\Feature\Dashboard;

use App\Models\Book;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Stationery;
use App\Models\StationerySubcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardDailySalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_limits_book_sales_to_cash_customer_invoices(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $cashCustomer = Customer::create(['name' => 'Cash Customer', 'is_system' => true]);
        $creditCustomer = Customer::create(['name' => 'Credit Customer']);
        $regular = StationerySubcategory::create(['name' => 'Writing']);
        $bags = StationerySubcategory::create(['name' => 'Bags']);
        $book = Book::create(['title' => 'Daily Book', 'sale_price' => 10, 'purchase_price' => 5, 'quantity' => 10]);
        $pen = Stationery::create(['name' => 'Daily Pen', 'sale_price' => 4, 'purchase_price' => 1, 'quantity' => 10, 'stationery_subcategory_id' => $regular->id]);
        $bag = Stationery::create(['name' => 'Daily Bag', 'sale_price' => 20, 'purchase_price' => 8, 'quantity' => 10, 'stationery_subcategory_id' => $bags->id]);

        $sale = Invoice::create(['invoice_type' => 'sale', 'customer_id' => $cashCustomer->id, 'total' => 30.6, 'paid' => 30.6, 'remaining' => 0, 'payment_type' => 'cash', 'date' => today(), 'user_id' => $admin->id]);
        $sale->items()->createMany([
            ['item_type' => 'book', 'item_id' => $book->id, 'quantity' => 1, 'sale_price' => 10, 'purchase_price' => 0, 'subtotal' => 10],
            ['item_type' => 'stationery', 'item_id' => $pen->id, 'quantity' => 1, 'sale_price' => 4, 'purchase_price' => 0, 'subtotal' => 4],
            ['item_type' => 'stationery', 'item_id' => $bag->id, 'quantity' => 2, 'sale_price' => 20, 'purchase_price' => 0, 'subtotal' => 40],
        ]);

        $creditSale = Invoice::create(['invoice_type' => 'sale', 'customer_id' => $creditCustomer->id, 'total' => 10, 'paid' => 0, 'remaining' => 10, 'payment_type' => 'on_account', 'date' => today(), 'user_id' => $admin->id]);
        $creditSale->items()->create([
            'item_type' => 'book', 'item_id' => $book->id, 'quantity' => 1,
            'sale_price' => 10, 'purchase_price' => 5, 'subtotal' => 10,
        ]);

        $oldSale = Invoice::create(['invoice_type' => 'sale', 'total' => 100, 'paid' => 100, 'remaining' => 0, 'payment_type' => 'cash', 'date' => today()->subDay(), 'user_id' => $admin->id]);
        $oldSale->items()->create(['item_type' => 'book', 'item_id' => $book->id, 'quantity' => 10, 'sale_price' => 10, 'purchase_price' => 5, 'subtotal' => 100]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee("TODAY'S SALES", false)
            ->assertDontSee('DAILY CUSTOMER SALES')
            ->assertDontSee('Open Daily Customer Sales')
            ->assertDontSee('Total Customers')
            ->assertDontSee('BOOK LOOKUP')
            ->assertDontSee('Book Info and Price')
            ->assertDontSee('Search by barcode or title.')
            ->assertSee('Cash Customer Books')
            ->assertSee('data-today-sales="books">$5.667', false)
            ->assertSee('data-today-cost="books">$5.000', false)
            ->assertSee('data-today-profit="books">$0.667', false)
            ->assertSee('data-today-sales="stationery">$2.267', false)
            ->assertSee('data-today-cost="stationery">$1.000', false)
            ->assertSee('data-today-profit="stationery">$1.267', false)
            ->assertSee('data-today-sales="bags">$22.667', false)
            ->assertSee('data-today-cost="bags">$16.000', false)
            ->assertSee('data-today-profit="bags">$6.667', false)
            ->assertSee('Total of All Product Groups')
            ->assertSee('data-today-sales="total">$30.600', false)
            ->assertSee('data-today-cost="total">$22.000', false)
            ->assertSee('data-today-profit="total">$8.600', false);
    }
}
