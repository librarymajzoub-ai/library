<?php

namespace Tests\Feature\Books;

use App\Models\Book;
use App\Models\BookSubcategory;
use App\Models\Stationery;
use App\Models\StationerySubcategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemLabelStudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_label_studio_and_see_searchable_coded_items(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $bookSubcategory = BookSubcategory::create([
            'name' => 'School Books',
        ]);

        $stationerySubcategory = StationerySubcategory::create([
            'name' => 'Writing',
        ]);

        Book::create([
            'code' => 'BK12345',
            'title' => 'Advanced Math Notebook',
            'book_subcategory_id' => $bookSubcategory->id,
            'sale_price' => 12.50,
            'quantity' => 5,
        ]);

        Book::create([
            'code' => null,
            'title' => 'Pending Book',
            'book_subcategory_id' => $bookSubcategory->id,
            'sale_price' => 8.50,
            'quantity' => 2,
        ]);

        Stationery::create([
            'code' => 'ST77777',
            'name' => 'Blue Gel Pen',
            'stationery_subcategory_id' => $stationerySubcategory->id,
            'sale_price' => 1.50,
            'quantity' => 11,
        ]);

        $response = $this->actingAs($admin)->get(route('item-labels.index'));

        $response->assertOk();
        $response->assertSeeText('Advanced Math Notebook');
        $response->assertSeeText('Blue Gel Pen');
        $response->assertSeeText('Pending Book');
        $response->assertSee('BK12345', false);
        $response->assertSee('ST77777', false);
        $response->assertSee('labelSearchMatches', false);
        $response->assertSee('Search by code or item name', false);
        $response->assertSee('normalizeArabicSearchCharacters', false);
        $response->assertSee("[^\\p{L}\\p{N}]+", false);
    }

    public function test_custom_thermal_price_labels_do_not_force_an_extra_blank_page(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->actingAs($admin)->post(route('item-labels.print'), [
            'custom_label' => true,
            'content_mode' => 'price',
            'custom_sale_price' => 2.50,
            'custom_unit_name' => 'Pcs',
            'custom_copies' => 2,
            'layout' => 'xp-365b',
        ]);

        $response->assertOk();
        $response->assertSee('body.layout-xp-365b .print-page', false);
        $response->assertSee('page-break-after: auto', false);
        $response->assertSee('$2.50', false);
    }
}
