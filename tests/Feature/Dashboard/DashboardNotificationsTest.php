<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_missing_code_reminder_on_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        DB::table('books')->insert([
            'code' => null,
            'title' => 'Missing Code Book',
            'purchase_price' => 5,
            'sale_price' => 8,
            'quantity' => 0,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('stationeries')->insert([
            'code' => null,
            'name' => 'Missing Code Pen',
            'purchase_price' => 1,
            'sale_price' => 2,
            'quantity' => 0,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Books Missing Codes');
        $response->assertSee('Stationery Missing Codes');
        $response->assertSee('Open Label Studio to generate codes later.');
    }
}
