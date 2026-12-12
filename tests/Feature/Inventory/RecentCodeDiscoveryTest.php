<?php

namespace Tests\Feature\Inventory;

use App\Models\Book;
use App\Models\Stationery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecentCodeDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_books_index_can_sort_recently_coded_items_first(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Book::query()->create([
            'title' => 'Older Coded Book',
            'code' => 'BK-OLD',
            'code_assigned_at' => now()->subDays(3),
            'quantity' => 1,
        ]);

        Book::query()->create([
            'title' => 'Newest Coded Book',
            'code' => 'BK-NEW',
            'code_assigned_at' => now(),
            'quantity' => 1,
        ]);

        Book::query()->create([
            'title' => 'Uncoded Book',
            'code' => null,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($admin)->get(route('books.index', [
            'sort' => 'code_recent',
        ]));

        $response->assertOk();
        $response->assertSeeInOrder([
            'Newest Coded Book',
            'Older Coded Book',
            'Uncoded Book',
        ]);
        $response->assertSee('Code added');
    }

    public function test_stationeries_index_can_sort_recently_coded_items_first(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        Stationery::query()->create([
            'name' => 'Older Coded Pen',
            'code' => 'ST-OLD',
            'code_assigned_at' => now()->subDays(3),
            'quantity' => 1,
        ]);

        Stationery::query()->create([
            'name' => 'Newest Coded Pen',
            'code' => 'ST-NEW',
            'code_assigned_at' => now(),
            'quantity' => 1,
        ]);

        Stationery::query()->create([
            'name' => 'Uncoded Pen',
            'code' => null,
            'quantity' => 1,
        ]);

        $response = $this->actingAs($admin)->get(route('stationeries.index', [
            'sort' => 'code_recent',
        ]));

        $response->assertOk();
        $response->assertSeeInOrder([
            'Newest Coded Pen',
            'Older Coded Pen',
            'Uncoded Pen',
        ]);
        $response->assertSee('Code added');
    }
}
