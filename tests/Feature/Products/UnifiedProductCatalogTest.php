<?php

namespace Tests\Feature\Products;

use App\Models\Book;
use App\Models\BookCollection;
use App\Models\BookSubcategory;
use App\Models\Brand;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductClassification;
use App\Models\ProductLegacyKey;
use App\Models\Publisher;
use App\Models\Stationery;
use App\Models\StationerySubcategory;
use App\Models\Supplier;
use App\Models\User;
use App\Services\LegacyApplicationReconciliation;
use App\Services\UnifiedProductRegistry;
use App\Services\UnifiedProductResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UnifiedProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_registry_is_collision_safe_rerunnable_and_preserves_collection_stock_resolution(): void
    {
        $bookCategory = BookSubcategory::query()->create(['name' => 'Legacy House']);
        $stationeryCategory = StationerySubcategory::query()->create(['name' => 'Writing']);

        DB::table('books')->insert([
            'id' => 42,
            'code' => 'BOOK-42',
            'title' => 'Collision Book',
            'book_subcategory_id' => $bookCategory->id,
            'school_names' => json_encode(['Green School']),
            'grade_names' => json_encode(['Grade 4']),
            'purchase_price' => 4,
            'sale_price' => 7,
            'quantity' => 12,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('stationeries')->insert([
            'id' => 42,
            'code' => 'STATIONERY-42',
            'name' => 'Collision Pen',
            'stationery_subcategory_id' => $stationeryCategory->id,
            'purchase_price' => 1,
            'sale_price' => 2,
            'quantity' => 20,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $collection = BookCollection::query()->create([
            'code' => 'COLL-1',
            'name' => 'Grade Four Set',
        ]);
        $collection->items()->create([
            'book_id' => 42,
            'quantity' => 2,
        ]);

        $invoice = Invoice::query()->create([
            'invoice_type' => 'sale',
            'total' => 1,
            'paid' => 1,
            'remaining' => 0,
            'payment_type' => 'cash',
            'date' => now(),
        ]);
        $invoice->items()->create([
            'item_type' => 'book',
            'item_id' => 999999,
            'quantity' => 1,
            'base_quantity' => 0,
            'sale_price' => 1,
            'purchase_price' => 0,
            'subtotal' => 1,
        ]);

        $reconciliation = app(LegacyApplicationReconciliation::class);
        $before = $reconciliation->capture();
        $first = app(UnifiedProductRegistry::class)->sync(10);
        $after = $reconciliation->capture();

        $this->assertTrue($first['validation']['valid']);
        $this->assertSame(4, Product::query()->count());
        $this->assertSame(4, ProductLegacyKey::query()->count());
        $this->assertTrue($reconciliation->compare($before, $after)['matches']);

        $bookProduct = ProductLegacyKey::query()
            ->where(['legacy_type' => 'book', 'legacy_id' => 42])
            ->firstOrFail()
            ->product;
        $stationeryProduct = ProductLegacyKey::query()
            ->where(['legacy_type' => 'stationery', 'legacy_id' => 42])
            ->firstOrFail()
            ->product;

        $this->assertNotSame($bookProduct->id, $stationeryProduct->id);
        $this->assertSame('book', $bookProduct->product_type);
        $this->assertSame('stationery', $stationeryProduct->product_type);
        $this->assertTrue($bookProduct->publishers->contains('name', 'Legacy House'));
        $this->assertDatabaseHas('product_classifications', [
            'code' => 'book_type.novels',
            'name' => 'Novels',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('product_attributes', [
            'product_id' => $bookProduct->id,
            'attribute_key' => 'school',
            'attribute_value' => 'Green School',
        ]);
        $this->assertDatabaseHas('product_classifications', [
            'source_type' => 'stationery_subcategory',
            'source_id' => $stationeryCategory->id,
            'parent_id' => Product::query()
                ->where('product_type', 'stationery')
                ->firstOrFail()
                ->classifications()
                ->firstOrFail()
                ->parent_id,
        ]);

        $historical = ProductLegacyKey::query()
            ->where(['legacy_type' => 'book', 'legacy_id' => 999999])
            ->firstOrFail()
            ->product;
        $this->assertTrue($historical->is_historical_tombstone);
        $this->assertFalse($historical->is_active);

        $resolver = app(UnifiedProductResolver::class);
        $collectionProduct = $resolver->productForLegacy('book_collection', $collection->id);
        $this->assertNotNull($collectionProduct);
        $this->assertSame(6, $resolver->legacyRecord($collectionProduct)->quantity);

        Book::query()->whereKey(42)->update(['quantity' => 8]);
        $this->assertSame(4, $resolver->legacyRecord($collectionProduct)->quantity);

        $second = app(UnifiedProductRegistry::class)->sync(10);
        $this->assertTrue($second['validation']['valid']);
        $this->assertSame(4, Product::query()->count());
        $this->assertSame(4, ProductLegacyKey::query()->count());
        $this->assertTrue($resolver->mappingIsValid($bookProduct->legacyKey));
        $this->assertTrue($resolver->mappingIsValid($historical->legacyKey));
    }

    public function test_feature_flag_keeps_catalog_hidden_and_enabled_catalog_is_read_only_and_admin_only(): void
    {
        $book = Book::query()->create([
            'code' => 'FLAG-BOOK',
            'title' => 'Flagged Catalog Book',
            'purchase_price' => 5,
            'sale_price' => 8,
            'quantity' => 3,
            'sold_quantity' => 0,
        ]);
        app(UnifiedProductRegistry::class)->sync();

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        config(['features.unified_product_catalog' => false]);
        $this->actingAs($admin)->get(route('products.catalog'))->assertNotFound();

        config(['features.unified_product_catalog' => true]);
        $this->actingAs($user)->get(route('products.catalog'))->assertForbidden();

        $product = app(UnifiedProductResolver::class)->productForLegacy('book', $book->id);
        $publisher = Publisher::query()->create([
            'name' => 'Example Publisher',
            'normalized_name' => 'example publisher',
        ]);
        $product->publishers()->attach($publisher->id, ['is_primary' => true]);

        $legacyBefore = Book::query()->findOrFail($book->id)->toArray();
        $this->actingAs($admin)
            ->get(route('products.catalog', ['publisher_id' => $publisher->id]))
            ->assertOk()
            ->assertSee('Flagged Catalog Book')
            ->assertSee('Example Publisher');
        $this->assertSame($legacyBefore, Book::query()->findOrFail($book->id)->toArray());
    }

    public function test_legacy_invoice_return_cashbox_stock_costing_and_reports_remain_compatible_after_sync(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = Customer::query()->create(['name' => 'Compatibility Customer']);
        $supplier = Supplier::query()->create(['name' => 'Compatibility Supplier']);
        Currency::query()->create(['name' => 'USD', 'rate_to_lbp' => 1]);
        $book = Book::query()->create([
            'code' => 'COMPAT-BOOK',
            'title' => 'Compatibility Component',
            'purchase_price' => 2,
            'sale_price' => 5,
            'quantity' => 0,
            'sold_quantity' => 0,
        ]);
        $collection = BookCollection::query()->create([
            'code' => 'COMPAT-COLLECTION',
            'name' => 'Compatibility Collection',
        ]);
        $collection->items()->create(['book_id' => $book->id, 'quantity' => 2]);

        app(UnifiedProductRegistry::class)->sync();
        $collectionProduct = app(UnifiedProductResolver::class)
            ->productForLegacy('book_collection', $collection->id);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 40,
            'discount' => 0,
            'supplier_id' => $supplier->id,
            'items' => [[
                'item_type' => 'book',
                'item_id' => $book->id,
                'quantity' => 20,
                'sale_price' => 5,
                'purchase_price' => 2,
            ]],
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'sale',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 20,
            'discount' => 0,
            'customer_id' => $customer->id,
            'items' => [[
                'item_type' => 'book_collection',
                'item_id' => $collection->id,
                'quantity' => 2,
                'sale_price' => 10,
                'purchase_price' => 4,
            ]],
        ])->assertSessionHasNoErrors();

        $sale = Invoice::query()->where('invoice_type', 'sale')->firstOrFail();
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $sale->id,
            'item_type' => 'book_collection',
            'item_id' => $collection->id,
            'quantity' => 2,
        ]);
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'quantity' => 16,
            'sold_quantity' => 4,
        ]);
        $this->assertDatabaseHas('cashbox_transactions', [
            'invoice_id' => $sale->id,
            'type' => 'income',
            'amount' => 20,
        ]);
        $this->assertSame(4, (int) DB::table('sale_allocations')
            ->where('invoice_id', $sale->id)
            ->where('item_type', 'book')
            ->where('item_id', $book->id)
            ->sum('quantity'));
        $this->assertSame(8, app(UnifiedProductResolver::class)
            ->legacyRecord($collectionProduct)->quantity);

        $this->actingAs($admin)->post(route('invoices.store'), [
            'invoice_type' => 'sale_return',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 20,
            'discount' => 0,
            'customer_id' => $customer->id,
            'items' => [[
                'item_type' => 'book_collection',
                'item_id' => $collection->id,
                'quantity' => 2,
                'sale_price' => 10,
                'purchase_price' => 4,
            ]],
        ])->assertSessionHasNoErrors();

        $return = Invoice::query()->where('invoice_type', 'sale_return')->firstOrFail();
        $this->assertDatabaseHas('books', [
            'id' => $book->id,
            'quantity' => 20,
            'sold_quantity' => 0,
        ]);
        $this->assertDatabaseHas('cashbox_transactions', [
            'invoice_id' => $return->id,
            'type' => 'expense',
            'amount' => 20,
        ]);
        $this->assertSame(-4, (int) DB::table('sale_allocations')
            ->where('invoice_id', $return->id)
            ->where('item_type', 'book')
            ->where('item_id', $book->id)
            ->sum('quantity'));
        $this->assertSame(10, app(UnifiedProductResolver::class)
            ->legacyRecord($collectionProduct)->quantity);

        $this->actingAs($admin)->get(route('reports.sales'))->assertOk();
        $this->actingAs($admin)->get(route('reports.stocks'))->assertOk();
        $this->assertTrue(app(UnifiedProductRegistry::class)->validate()['valid']);
    }

    public function test_admin_can_manage_taxonomy_and_create_legacy_products_with_unified_metadata(): void
    {
        config(['features.unified_product_catalog' => true]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        app(UnifiedProductRegistry::class)->sync();

        $bookRoot = ProductClassification::query()->where('code', 'catalog.books')->firstOrFail();
        $stationeryRoot = ProductClassification::query()->where('code', 'catalog.stationery')->firstOrFail();
        $collectionRoot = ProductClassification::query()->where('code', 'catalog.book_collections')->firstOrFail();

        $this->actingAs($admin)->post(route('products.taxonomy.classifications.store'), [
            'scope' => 'book',
            'parent_id' => $bookRoot->id,
            'name' => 'Rare Books',
        ])->assertRedirect();
        $this->actingAs($admin)->post(route('products.taxonomy.classifications.store'), [
            'scope' => 'stationery',
            'parent_id' => $stationeryRoot->id,
            'name' => 'Drawing Supplies',
        ])->assertRedirect();
        $this->actingAs($admin)->post(route('products.taxonomy.classifications.store'), [
            'scope' => 'book_collection',
            'parent_id' => $collectionRoot->id,
            'name' => 'School Sets',
        ])->assertRedirect();
        $this->actingAs($admin)->post(route('products.taxonomy.publishers.store'), [
            'name' => 'Cedar House',
        ])->assertRedirect();
        $this->actingAs($admin)->post(route('products.taxonomy.brands.store'), [
            'name' => 'Fine Line',
        ])->assertRedirect();

        $bookClassification = ProductClassification::query()->where('name', 'Rare Books')->firstOrFail();
        $stationeryClassification = ProductClassification::query()->where('name', 'Drawing Supplies')->firstOrFail();
        $collectionClassification = ProductClassification::query()->where('name', 'School Sets')->firstOrFail();
        $publisher = Publisher::query()->where('name', 'Cedar House')->firstOrFail();
        $brand = Brand::query()->where('name', 'Fine Line')->firstOrFail();

        $this->actingAs($admin)->get(route('books.create'))
            ->assertOk()->assertSee('Unified catalog metadata')->assertSee('Cedar House');
        $this->actingAs($admin)->get(route('stationeries.create'))
            ->assertOk()
            ->assertSee('Add New Stationery Item')
            ->assertSee('Classification &amp; brand', false)
            ->assertSee('Drawing Supplies')
            ->assertSee('Fine Line');
        $this->actingAs($admin)->post(route('books.store'), [
            'code' => 'PHASE-F-BOOK',
            'title' => 'Phase F Dictionary',
            'quantity' => 4,
            'sale_price' => 15,
            'unified_classification_ids' => [$bookClassification->id],
            'unified_publisher_id' => $publisher->id,
            'unified_attributes' => [
                'author' => 'Maya Author',
                'language' => 'English',
                'isbn' => '9780000000001',
                'subject' => 'Language',
                'edition' => 'Second',
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $book = Book::query()->where('code', 'PHASE-F-BOOK')->firstOrFail();
        $bookProduct = app(UnifiedProductResolver::class)->productForLegacy('book', $book->id);
        $this->assertNotNull($bookProduct);
        $this->assertTrue($bookProduct->classifications->contains($bookClassification));
        $this->assertTrue($bookProduct->publishers->contains($publisher));
        $this->assertDatabaseHas('product_attributes', [
            'product_id' => $bookProduct->id,
            'attribute_key' => 'author',
            'attribute_value' => 'Maya Author',
            'attribute_source' => 'manual',
        ]);

        $this->actingAs($admin)->post(route('stationeries.store'), [
            'code' => 'PHASE-F-STATIONERY',
            'name' => 'Phase F Marker',
            'quantity' => 10,
            'sale_price' => 3,
            'unified_classification_ids' => [$stationeryClassification->id],
            'unified_brand_id' => $brand->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $stationery = Stationery::query()->where('code', 'PHASE-F-STATIONERY')->firstOrFail();
        $stationeryProduct = app(UnifiedProductResolver::class)->productForLegacy('stationery', $stationery->id);
        $this->assertNotNull($stationeryProduct);
        $this->assertTrue($stationeryProduct->classifications->contains($stationeryClassification));
        $this->assertTrue($stationeryProduct->brands->contains($brand));

        $secondStationery = Stationery::query()->create([
            'code' => 'PHASE-F-STATIONERY-OTHER',
            'name' => 'Phase F Stapler',
            'purchase_price' => 1,
            'sale_price' => 2,
            'quantity' => 7,
            'sold_quantity' => 0,
        ]);
        app(UnifiedProductRegistry::class)->syncLegacyModel($secondStationery);

        $this->actingAs($admin)->get(route('stationeries.index'))
            ->assertOk()
            ->assertSee('All classifications')
            ->assertSee('Drawing Supplies')
            ->assertSee('Fine Line')
            ->assertSee('Phase F Marker')
            ->assertSee('Phase F Stapler');
        $this->actingAs($admin)->get(route('stationeries.index', [
            'classification' => $stationeryClassification->id,
        ]))
            ->assertOk()
            ->assertSee('Phase F Marker')
            ->assertDontSee('Phase F Stapler');

        $secondBook = Book::query()->create([
            'code' => 'PHASE-F-COMPONENT',
            'title' => 'Phase F Component',
            'purchase_price' => 2,
            'sale_price' => 4,
            'quantity' => 5,
            'sold_quantity' => 0,
        ]);
        $this->actingAs($admin)->post(route('book-collections.store'), [
            'code' => 'PHASE-F-COLLECTION',
            'name' => 'Phase F School Set',
            'items' => [
                ['book_id' => $book->id, 'quantity' => 1],
                ['book_id' => $secondBook->id, 'quantity' => 1],
            ],
            'unified_classification_ids' => [$collectionClassification->id],
            'unified_publisher_id' => $publisher->id,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $collection = BookCollection::query()->where('code', 'PHASE-F-COLLECTION')->firstOrFail();
        $collectionProduct = app(UnifiedProductResolver::class)->productForLegacy('book_collection', $collection->id);
        $this->assertTrue($collectionProduct->classifications->contains($collectionClassification));
        $this->assertTrue($collectionProduct->publishers->contains($publisher));

        $this->actingAs($admin)->get(route('books.index'))
            ->assertOk()
            ->assertSee('All classifications')
            ->assertSee('Rare Books')
            ->assertSee('Cedar House')
            ->assertSee('Phase F Dictionary')
            ->assertSee('Phase F Component');
        $this->actingAs($admin)->get(route('books.index', [
            'classification' => $bookClassification->id,
        ]))
            ->assertOk()
            ->assertSee('Phase F Dictionary')
            ->assertDontSee('Phase F Component');

        $this->actingAs($admin)->get(route('products.taxonomy.index'))
            ->assertOk()->assertSee('Novels')->assertSee('Rare Books')->assertSee('Fine Line');
    }

    public function test_legacy_creation_bypasses_unified_layer_when_feature_flag_is_disabled(): void
    {
        config(['features.unified_product_catalog' => false]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get(route('books.create'))
            ->assertOk()->assertDontSee('Unified catalog metadata');
        $this->actingAs($admin)->get(route('stationeries.create'))
            ->assertOk()
            ->assertDontSee('Unified catalog metadata')
            ->assertDontSee('Classification &amp; brand', false);
        $this->actingAs($admin)->get(route('books.index'))
            ->assertOk()
            ->assertDontSee('All classifications')
            ->assertDontSee('Unclassified');
        $this->actingAs($admin)->get(route('stationeries.index'))
            ->assertOk()
            ->assertDontSee('All classifications')
            ->assertDontSee('Unclassified');
        $this->actingAs($admin)->get(route('products.taxonomy.index'))->assertNotFound();
        $this->actingAs($admin)->post(route('books.store'), [
            'code' => 'LEGACY-ONLY-BOOK',
            'title' => 'Legacy Only Book',
            'quantity' => 2,
            'sale_price' => 7,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $book = Book::query()->where('code', 'LEGACY-ONLY-BOOK')->firstOrFail();
        $this->assertDatabaseHas('books', ['id' => $book->id, 'quantity' => 2]);
        $this->assertDatabaseMissing('product_legacy_keys', [
            'legacy_type' => 'book',
            'legacy_id' => $book->id,
        ]);
    }
}
