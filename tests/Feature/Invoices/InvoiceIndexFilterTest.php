<?php

namespace Tests\Feature\Invoices;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceIndexFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_index_loads_only_one_page_and_preserves_filters(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $attributes = [
            'invoice_type' => 'sale', 'payment_type' => 'cash', 'currency' => 'USD',
            'exchange_rate' => 1, 'discount' => 0, 'paid' => 10, 'total' => 10,
            'remaining' => 0, 'date' => now(), 'user_id' => $admin->id,
        ];
        $ids = collect(range(1, 60))->map(fn () => Invoice::query()->create($attributes)->id);
        $purchase = Invoice::query()->create(array_replace($attributes, ['invoice_type' => 'purchase']));
        $retrieved = 0;
        Invoice::retrieved(function () use (&$retrieved) { $retrieved++; });

        $response = $this->actingAs($admin)->get(route('invoices.index', ['type' => 'sale']));
        $response->assertOk();
        $page = $response->viewData('invoices');
        $this->assertCount(25, $page);
        $this->assertLessThanOrEqual(26, $retrieved);
        $this->assertSame($ids->reverse()->take(25)->values()->all(), $page->getCollection()->modelKeys());
        $response->assertDontSee('Invoice #' . $purchase->id . '</span>', false);
        $response->assertDontSee('Invoice #' . $ids->first() . '</span>', false);
        $this->assertStringContainsString('type=sale', $page->nextPageUrl());
        $response->assertSee('Select this page');

        $second = $this->get($page->nextPageUrl())->assertOk()->viewData('invoices');
        $this->assertSame($ids->reverse()->slice(25, 25)->values()->all(), $second->getCollection()->modelKeys());
        $this->assertStringContainsString('type=sale', $second->previousPageUrl());
        $last = $this->get($second->nextPageUrl())->assertOk()->viewData('invoices');
        $this->assertCount(10, $last);
        $this->assertFalse($last->hasMorePages());
    }

    public function test_invoice_pagination_keeps_other_users_and_purchases_hidden(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $other = User::factory()->create(['role' => User::ROLE_USER]);
        $attributes = [
            'invoice_type' => 'sale', 'payment_type' => 'cash', 'currency' => 'USD',
            'exchange_rate' => 1, 'discount' => 0, 'paid' => 10, 'total' => 10,
            'remaining' => 0, 'date' => now(), 'user_id' => $user->id,
        ];
        foreach (range(1, 26) as $number) {
            Invoice::query()->create($attributes);
        }
        Invoice::query()->create(array_replace($attributes, ['user_id' => $other->id]));
        Invoice::query()->create(array_replace($attributes, ['invoice_type' => 'purchase']));

        $response = $this->actingAs($user)->get(route('invoices.index', ['page' => 2]));
        $response->assertOk();
        $invoices = $response->viewData('invoices');
        $this->assertCount(1, $invoices);
        $this->assertSame($user->id, $invoices->first()->user_id);
        $this->assertSame('sale', $invoices->first()->invoice_type);
    }

    public function test_invoice_index_can_go_to_an_exact_invoice_number(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $invoiceAttributes = [
            'invoice_type' => 'sale',
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 10,
            'total' => 10,
            'remaining' => 0,
            'date' => now(),
            'user_id' => $admin->id,
        ];

        $firstInvoice = Invoice::query()->create($invoiceAttributes);
        $targetInvoice = Invoice::query()->create($invoiceAttributes);

        $response = $this->actingAs($admin)->get(route('invoices.index', [
            'invoice_number' => $targetInvoice->id,
        ]));

        $response->assertOk();
        $response->assertSee('Invoice #' . $targetInvoice->id, false);
        $response->assertDontSee('Invoice #' . $firstInvoice->id, false);
        $response->assertSee('value="' . $targetInvoice->id . '"', false);
    }

    public function test_invoice_index_can_filter_by_customer_and_supplier(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $customerA = Customer::query()->create(['name' => 'Customer A']);
        $customerB = Customer::query()->create(['name' => 'Customer B']);
        $supplierA = Supplier::query()->create(['name' => 'Supplier A']);
        $supplierB = Supplier::query()->create(['name' => 'Supplier B']);

        $saleForCustomerA = Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customerA->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 10,
            'total' => 10,
            'remaining' => 0,
            'date' => now(),
            'user_id' => $admin->id,
        ]);

        $saleForCustomerB = Invoice::query()->create([
            'invoice_type' => 'sale',
            'customer_id' => $customerB->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 15,
            'total' => 15,
            'remaining' => 0,
            'date' => now(),
            'user_id' => $admin->id,
        ]);

        $purchaseForSupplierA = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplierA->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 20,
            'total' => 20,
            'remaining' => 0,
            'date' => now(),
            'user_id' => $admin->id,
        ]);

        $purchaseForSupplierB = Invoice::query()->create([
            'invoice_type' => 'purchase',
            'supplier_id' => $supplierB->id,
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 25,
            'total' => 25,
            'remaining' => 0,
            'date' => now(),
            'user_id' => $admin->id,
        ]);

        $customerResponse = $this->actingAs($admin)->get(route('invoices.index', [
            'customer_id' => $customerA->id,
        ]));

        $customerResponse->assertOk();
        $customerResponse->assertSee('Invoice #' . $saleForCustomerA->id, false);
        $customerResponse->assertDontSee('Invoice #' . $saleForCustomerB->id, false);
        $customerResponse->assertDontSee('Invoice #' . $purchaseForSupplierA->id, false);
        $customerResponse->assertDontSee('Invoice #' . $purchaseForSupplierB->id, false);

        $supplierResponse = $this->actingAs($admin)->get(route('invoices.index', [
            'supplier_id' => $supplierB->id,
        ]));

        $supplierResponse->assertOk();
        $supplierResponse->assertSee('Invoice #' . $purchaseForSupplierB->id, false);
        $supplierResponse->assertDontSee('Invoice #' . $purchaseForSupplierA->id, false);
        $supplierResponse->assertDontSee('Invoice #' . $saleForCustomerA->id, false);
        $supplierResponse->assertDontSee('Invoice #' . $saleForCustomerB->id, false);
    }

    public function test_invoice_index_separates_customers_and_employees_in_the_customer_filter(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = Customer::query()->create([
            'name' => 'Regular Account',
            'customer_type' => 'customer',
        ]);
        $employee = Customer::query()->create([
            'name' => 'Employee Account',
            'customer_type' => 'employee',
        ]);

        $response = $this->actingAs($admin)->get(route('invoices.index'));

        $response->assertOk();
        $response->assertSeeInOrder([
            '<optgroup label="Customers">',
            'value="' . $customer->id . '"',
            'Regular Account',
            '<optgroup label="Employees">',
            'value="' . $employee->id . '"',
            'Employee Account',
        ], false);
    }

    public function test_invoice_index_orders_newest_created_record_first_even_when_dates_are_out_of_order(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
        ]);

        $futureDatedInvoice = Invoice::query()->create([
            'invoice_type' => 'sale',
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 10,
            'total' => 10,
            'remaining' => 0,
            'date' => '2026-06-13 10:00:00',
            'created_at' => '2026-06-13 10:00:00',
            'updated_at' => '2026-06-13 10:00:00',
            'user_id' => $admin->id,
        ]);

        $newerRecord = Invoice::query()->create([
            'invoice_type' => 'sale',
            'payment_type' => 'cash',
            'currency' => 'USD',
            'exchange_rate' => 1,
            'discount' => 0,
            'paid' => 15,
            'total' => 15,
            'remaining' => 0,
            'date' => '2026-06-12 18:38:18',
            'created_at' => '2026-06-12 18:38:18',
            'updated_at' => '2026-06-12 18:38:18',
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('invoices.index'));

        $response->assertOk();
        $response->assertSeeInOrder([
            'Invoice #' . $newerRecord->id,
            'Invoice #' . $futureDatedInvoice->id,
        ], false);
    }

    public function test_invoice_index_restores_the_last_filters_when_returning_without_query_parameters(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = Customer::query()->create(['name' => 'Remembered Customer']);

        $this->actingAs($admin)->get(route('invoices.index', [
            'type' => 'sale',
            'payment_status' => 'paid',
            'customer_id' => $customer->id,
        ]))->assertOk();

        $this->get(route('invoices.index'))
            ->assertRedirect(route('invoices.index', [
                'type' => 'sale',
                'payment_status' => 'paid',
                'customer_id' => $customer->id,
            ]));
    }

    public function test_reset_clears_the_remembered_invoice_filters(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->get(route('invoices.index', ['type' => 'purchase']))
            ->assertOk();

        $this->get(route('invoices.index', ['reset_filters' => 1]))
            ->assertRedirect(route('invoices.index'));

        $this->get(route('invoices.index'))->assertOk();
        $this->assertFalse(session()->has('invoices.index.filters'));
    }
}
