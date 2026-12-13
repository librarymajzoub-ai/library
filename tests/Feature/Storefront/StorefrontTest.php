<?php

namespace Tests\Feature\Storefront;

use App\Models\Book;
use App\Models\OnlineOrder;
use App\Models\Stationery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_browse_products_add_to_cart_and_place_order_request(): void
    {
        $book = Book::query()->create([
            'code' => 'BK-001',
            'title' => 'Mathematics Grade 3',
            'quantity' => 10,
            'sale_price' => 12.5,
        ]);
        $stationery = Stationery::query()->create([
            'code' => 'ST-001',
            'name' => 'Blue Notebook',
            'quantity' => 8,
            'sale_price' => 3.25,
        ]);

        $this->get(route('storefront.home'))
            ->assertOk()
            ->assertSee('Mathematics Grade 3')
            ->assertSee('Add to cart');

        $this->get(route('storefront.index', ['type' => 'book']))
            ->assertSee('Mathematics Grade 3')
            ->assertDontSee('Blue Notebook');
        $this->get(route('storefront.index', ['type' => 'stationery']))
            ->assertSee('Blue Notebook')
            ->assertDontSee('Mathematics Grade 3');

        $this->post(route('storefront.cart.add'), [
            'type' => 'book',
            'id' => $book->id,
            'quantity' => 2,
        ])->assertRedirect(route('storefront.cart'));

        $this->get(route('storefront.checkout'))->assertOk()->assertSee('Checkout');

        $response = $this->post(route('storefront.checkout.place'), [
            'customer_name' => 'Parent Example',
            'phone' => '70123456',
            'email' => 'parent@example.com',
            'address' => 'School pickup',
        ]);

        $order = OnlineOrder::query()->firstOrFail();
        $response->assertRedirect(route('storefront.order-success', $order));
        $this->assertSame('pending', $order->status);
        $this->assertSame(2, $order->items()->firstOrFail()->quantity);
        $this->assertSame(25.0, (float) $order->total);
    }

    public function test_employee_can_review_online_orders_but_guest_cannot(): void
    {
        $this->get(route('online-orders.index'))->assertRedirect(route('login'));

        $employee = User::factory()->create(['role' => User::ROLE_USER]);
        $this->actingAs($employee)->get(route('online-orders.index'))->assertOk()->assertSee('Online Orders');
    }
}
