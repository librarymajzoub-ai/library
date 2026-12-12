<?php

namespace Tests\Feature\Currency;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrencyManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_create_page_works_even_when_usd_currency_is_missing(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->actingAs($admin)->get(route('invoices.create'));

        $response->assertOk();
        $response->assertSee('Currency Management', false);
        $response->assertSee('exchange_rate', false);
    }

    public function test_admin_can_seed_default_currencies(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->actingAs($admin)->post(route('currencies.seed-defaults'));

        $response->assertRedirect(route('currencies.index'));
        $this->assertDatabaseHas('currencies', [
            'name' => 'USD',
            'rate_to_lbp' => 90000,
        ]);
        $this->assertDatabaseHas('currencies', [
            'name' => 'LBP',
            'rate_to_lbp' => 1,
        ]);
    }
}
