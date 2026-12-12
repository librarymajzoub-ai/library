<?php

namespace Tests\Feature\Books;

use App\Models\User;
use App\Services\AntoineBookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AntoineLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_antoine_results(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $service = $this->mock(AntoineBookService::class);
        $service->shouldReceive('suggest')
            ->once()
            ->with('math')
            ->andReturn([
                ['title' => 'Math', 'num_results' => 7737],
            ]);
        $service->shouldReceive('search')
            ->once()
            ->with('math', 1, 12)
            ->andReturn([
                [
                    'title' => 'Mathématiques Cm1 (2025)',
                    'price' => 10.25,
                    'url' => 'https://www.antoineonline.com/intr/en/math-cm1.html',
                    'image' => null,
                    'availability' => 'available',
                ],
            ]);

        $response = $this->actingAs($admin)->getJson(route('books.antoine.search', [
            'q' => 'math',
        ]));

        $response->assertOk()
            ->assertJsonPath('query', 'math')
            ->assertJsonPath('scope', 'search')
            ->assertJsonPath('suggestions.0.title', 'Math')
            ->assertJsonPath('results.0.title', 'Mathématiques Cm1 (2025)');
    }

    public function test_non_admin_cannot_access_antoine_lookup(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $response = $this->actingAs($user)->getJson(route('books.antoine.search'));

        $response->assertForbidden();
    }

    public function test_lookup_falls_back_to_suggestions_when_full_search_times_out(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $service = $this->mock(AntoineBookService::class);
        $service->shouldReceive('suggest')
            ->once()
            ->with('nathan')
            ->andReturn([
                ['title' => 'Nathan Maths CM1', 'num_results' => 12],
            ]);
        $service->shouldReceive('search')
            ->once()
            ->with('nathan', 1, 12)
            ->andThrow(new \Illuminate\Http\Client\RequestException(new \Illuminate\Http\Client\Response(
                new \GuzzleHttp\Psr7\Response(504, [], 'Gateway Timeout')
            )));
        $service->shouldReceive('buildSearchUrl')
            ->once()
            ->with('Nathan Maths CM1')
            ->andReturn('https://www.antoineonline.com/intr/en/catalogsearch/result/?q=Nathan%20Maths%20CM1');

        $response = $this->actingAs($admin)->getJson(route('books.antoine.search', [
            'q' => 'nathan',
        ]));

        $response->assertOk()
            ->assertJsonPath('lookup_mode', 'fallback')
            ->assertJsonPath('results.0.title', 'Nathan Maths CM1')
            ->assertJsonPath('results.0.availability', 'search-only');
    }
}
