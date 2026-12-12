<?php

namespace Tests\Feature\Inventory;

use App\Models\BookSubcategory;
use App\Models\Currency;
use App\Models\InventoryItem;
use App\Models\InventorySession;
use App\Models\StationerySubcategory;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventoryWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manual_inventory_is_auto_approved_and_redirects_to_invoice_draft(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $bookId = DB::table('books')->insertGetId([
            'code' => 'BK-100',
            'title' => 'Inventory Book',
            'purchase_price' => 4.00,
            'sale_price' => 6.00,
            'quantity' => 2,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post(route('inventory.store'), [
            'date' => '2026-04-13',
            'items' => [
                [
                    'id' => $bookId,
                    'type' => 'book',
                    'quantity' => 5,
                    'sale_price' => 6.00,
                    'purchase_price' => 4.00,
                ],
            ],
        ]);

        $session = InventorySession::query()->first();

        $this->assertNotNull($session);
        $response->assertRedirect(route('invoices.create', ['inventory_session_id' => $session->id]));
        $this->assertDatabaseHas('inventory_sessions', [
            'id' => $session->id,
            'source' => 'manual_count',
            'status' => 'approved',
            'approved_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('inventory_items', [
            'inventory_session_id' => $session->id,
            'item_type' => 'book',
            'item_id' => $bookId,
            'quantity' => 5,
        ]);
    }

    public function test_regular_user_manual_inventory_requires_admin_approval(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-300',
            'name' => 'Inventory Pen',
            'purchase_price' => 1.00,
            'sale_price' => 2.00,
            'quantity' => 3,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('inventory.store'), [
            'date' => '2026-04-13',
            'items' => [
                [
                    'id' => $stationeryId,
                    'type' => 'stationery',
                    'quantity' => 4,
                    'sale_price' => 2.00,
                    'purchase_price' => 1.00,
                ],
            ],
        ]);

        $response->assertRedirect(route('inventory.index'));
        $this->assertDatabaseHas('inventory_sessions', [
            'user_id' => $user->id,
            'source' => 'manual_count',
            'status' => 'pending_approval',
            'approved_by' => null,
        ]);
    }

    public function test_user_with_supplier_delivery_permission_can_submit_delivery_check(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
            'can_receive_supplier_deliveries' => true,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Delivery Supplier',
            'email' => 'delivery@example.com',
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-301',
            'name' => 'Delivery Marker',
            'purchase_price' => 2.50,
            'sale_price' => 4.00,
            'quantity' => 0,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(route('inventory.store-supplier-delivery'), [
            'date' => '2026-04-13',
            'supplier_id' => $supplier->id,
            'delivery_reference' => 'DEL-42',
            'items' => [
                [
                    'id' => $stationeryId,
                    'type' => 'stationery',
                    'quantity' => 7,
                    'sale_price' => 4.00,
                    'purchase_price' => 2.50,
                ],
            ],
        ]);

        $response->assertRedirect(route('inventory.index'));
        $this->assertDatabaseHas('inventory_sessions', [
            'user_id' => $user->id,
            'supplier_id' => $supplier->id,
            'source' => 'supplier_delivery',
            'status' => 'pending_approval',
            'delivery_reference' => 'DEL-42',
        ]);
    }

    public function test_admin_can_create_missing_inventory_product_without_code(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->actingAs($admin)->postJson(route('inventory.create-missing-product'), [
            'type' => 'stationery',
            'code' => '',
            'name' => 'No Code Marker',
        ]);

        $response->assertOk();
        $response->assertJsonPath('name', 'No Code Marker');
        $response->assertJsonPath('code', null);

        $this->assertDatabaseHas('stationeries', [
            'name' => 'No Code Marker',
            'code' => null,
        ]);
    }

    public function test_admin_can_create_missing_book_without_code(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->actingAs($admin)->postJson(route('inventory.create-missing-product'), [
            'type' => 'book',
            'code' => '',
            'name' => 'No Code Book',
        ]);

        $response->assertOk();
        $response->assertJsonPath('name', 'No Code Book');
        $response->assertJsonPath('code', null);

        $this->assertDatabaseHas('books', [
            'title' => 'No Code Book',
            'code' => null,
        ]);
    }

    public function test_approved_inventory_session_prefills_invoice_draft_with_batched_product_data(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Fast Supplier',
            'email' => 'fast@example.com',
        ]);

        $bookSubcategory = BookSubcategory::query()->create([
            'name' => 'School',
        ]);

        $stationerySubcategory = StationerySubcategory::query()->create([
            'name' => 'Office',
        ]);

        $bookId = DB::table('books')->insertGetId([
            'code' => 'BK-BATCH',
            'title' => 'Batch Loaded Book',
            'book_subcategory_id' => $bookSubcategory->id,
            'purchase_price' => 4.00,
            'sale_price' => 8.00,
            'quantity' => 11,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-BATCH',
            'name' => 'Batch Loaded Pen',
            'stationery_subcategory_id' => $stationerySubcategory->id,
            'purchase_price' => 2.50,
            'sale_price' => 5.00,
            'quantity' => 7,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $session = InventorySession::query()->create([
            'user_id' => $admin->id,
            'supplier_id' => $supplier->id,
            'date' => '2026-04-13',
            'recorded_at' => now(),
            'source' => 'supplier_delivery',
            'status' => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        InventoryItem::query()->create([
            'inventory_session_id' => $session->id,
            'user_id' => $admin->id,
            'item_type' => 'book',
            'item_id' => $bookId,
            'quantity' => 5,
            'sale_price' => 8.00,
            'purchase_price' => 4.25,
        ]);

        InventoryItem::query()->create([
            'inventory_session_id' => $session->id,
            'user_id' => $admin->id,
            'item_type' => 'stationery',
            'item_id' => $stationeryId,
            'quantity' => 3,
            'sale_price' => 5.00,
            'purchase_price' => 2.75,
        ]);

        $response = $this->actingAs($admin)->get(route('invoices.create', [
            'inventory_session_id' => $session->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('prefillSupplierId', $supplier->id);
        $response->assertViewHas('preferredInvoiceType', 'purchase');
        $response->assertViewHas('inventoryDraft', function ($draft) {
            if ($draft->count() !== 2) {
                return false;
            }

            $book = $draft->firstWhere('code', 'BK-BATCH');
            $stationery = $draft->firstWhere('code', 'ST-BATCH');

            return $book !== null
                && $book['desc'] === 'Batch Loaded Book'
                && $book['subcategory'] === 'School'
                && $book['quantity'] === 5
                && (float) $book['purchase_price'] === 4.25
                && $stationery !== null
                && $stationery['desc'] === 'Batch Loaded Pen'
                && $stationery['subcategory'] === 'Office'
                && $stationery['quantity'] === 3
                && (float) $stationery['purchase_price'] === 2.75;
        });
    }

    public function test_inventory_origin_purchase_invoice_redirects_back_to_inventory_index_after_save(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Inventory Flow Supplier',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-INV-REDIRECT',
            'name' => 'Inventory Redirect Pen',
            'purchase_price' => 2.00,
            'sale_price' => 3.50,
            'quantity' => 5,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $session = InventorySession::query()->create([
            'user_id' => $admin->id,
            'supplier_id' => $supplier->id,
            'date' => '2026-04-13',
            'recorded_at' => now(),
            'source' => 'supplier_delivery',
            'status' => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        InventoryItem::query()->create([
            'inventory_session_id' => $session->id,
            'user_id' => $admin->id,
            'item_type' => 'stationery',
            'item_id' => $stationeryId,
            'quantity' => 4,
            'sale_price' => 3.50,
            'purchase_price' => 2.00,
        ]);

        $response = $this->actingAs($admin)->post(route('invoices.store'), [
            'inventory_session_id' => $session->id,
            'invoice_type' => 'purchase',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'paid' => 0,
            'discount' => 0,
            'supplier_id' => $supplier->id,
            'items' => [
                [
                    'item_type' => 'stationery',
                    'item_id' => $stationeryId,
                    'quantity' => 4,
                    'discount' => 0,
                    'sale_price' => 3.50,
                    'purchase_price' => 2.00,
                ],
            ],
        ]);

        $response->assertRedirect(route('inventory.index'));
    }

    public function test_inventory_origin_purchase_invoice_switches_stale_pending_filter_to_approved_after_save(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $requestUser = User::factory()->create([
            'role' => User::ROLE_USER,
        ]);

        $supplier = Supplier::query()->create([
            'name' => 'Pending Queue Supplier',
        ]);

        Currency::query()->create([
            'name' => 'USD',
            'rate_to_lbp' => 1,
        ]);

        $stationeryId = DB::table('stationeries')->insertGetId([
            'code' => 'ST-INV-PENDING',
            'name' => 'Inventory Pending Pen',
            'purchase_price' => 2.00,
            'sale_price' => 3.50,
            'quantity' => 5,
            'sold_quantity' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $session = InventorySession::query()->create([
            'user_id' => $requestUser->id,
            'supplier_id' => $supplier->id,
            'date' => '2026-04-13',
            'recorded_at' => now(),
            'source' => 'supplier_delivery',
            'status' => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);

        InventoryItem::query()->create([
            'inventory_session_id' => $session->id,
            'user_id' => $requestUser->id,
            'item_type' => 'stationery',
            'item_id' => $stationeryId,
            'quantity' => 4,
            'sale_price' => 3.50,
            'purchase_price' => 2.00,
        ]);

        $response = $this->actingAs($admin)->post(
            route('invoices.store', [
                'approval_status' => 'pending_approval',
                'user_id' => $requestUser->id,
            ]),
            [
                'inventory_session_id' => $session->id,
                'invoice_type' => 'purchase',
                'currency' => 'USD',
                'exchange_rate' => 1,
                'paid' => 0,
                'discount' => 0,
                'supplier_id' => $supplier->id,
                'items' => [
                    [
                        'item_type' => 'stationery',
                        'item_id' => $stationeryId,
                        'quantity' => 4,
                        'discount' => 0,
                        'sale_price' => 3.50,
                        'purchase_price' => 2.00,
                    ],
                ],
            ]
        );

        $response->assertRedirect(route('inventory.index', [
            'approval_status' => 'approved',
            'user_id' => $requestUser->id,
        ]));
    }
}
