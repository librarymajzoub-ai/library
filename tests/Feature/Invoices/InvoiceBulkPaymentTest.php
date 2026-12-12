<?php

namespace Tests\Feature\Invoices;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceBulkPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function invoice(User $user, array $attributes = []): Invoice
    {
        return Invoice::create(array_replace([
            'invoice_type' => 'sale', 'payment_type' => 'on_account',
            'currency' => 'USD', 'exchange_rate' => 90000, 'discount' => 0,
            'total' => 20, 'paid' => 0, 'remaining' => 20, 'user_id' => $user->id,
        ], $attributes));
    }

    public function test_bulk_payment_settles_individual_balances_and_is_idempotent(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $sale = $this->invoice($admin, ['paid' => 5, 'remaining' => 15]);
        $sale->cashTransactions()->create([
            'type' => 'income', 'amount' => 5, 'amount_usd' => 5,
            'currency' => 'USD', 'description' => 'Invoice payment', 'date' => now(),
        ]);
        $purchase = $this->invoice($admin, ['invoice_type' => 'purchase', 'total' => 30, 'remaining' => 30, 'currency' => 'LBP']);
        $untouched = $this->invoice($admin);
        $payload = ['invoice_ids' => [$sale->id, $purchase->id]];

        $this->actingAs($admin)->postJson(route('invoices.bulk-pay'), $payload)->assertOk();
        $this->postJson(route('invoices.bulk-pay'), $payload)->assertOk();

        $this->assertDatabaseHas('invoices', ['id' => $sale->id, 'paid' => 20, 'remaining' => 0]);
        $this->assertDatabaseHas('invoices', ['id' => $purchase->id, 'paid' => 30, 'remaining' => 0]);
        $this->assertDatabaseHas('invoices', ['id' => $untouched->id, 'paid' => 0, 'remaining' => 20]);
        $this->assertDatabaseCount('cashbox_transactions', 2);
        $this->assertDatabaseHas('cashbox_transactions', ['invoice_id' => $sale->id, 'amount_usd' => 20, 'type' => 'income']);
        $this->assertDatabaseHas('cashbox_transactions', ['invoice_id' => $purchase->id, 'amount_usd' => 30, 'amount' => 2700000, 'type' => 'expense']);
    }

    public function test_unauthorized_invoice_rejects_entire_batch(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $other = User::factory()->create(['role' => User::ROLE_USER]);
        $own = $this->invoice($user);
        $foreign = $this->invoice($other);

        $this->actingAs($user)->postJson(route('invoices.bulk-pay'), [
            'invoice_ids' => [$own->id, $foreign->id],
        ])->assertForbidden();

        $this->assertDatabaseHas('invoices', ['id' => $own->id, 'paid' => 0]);
        $this->assertDatabaseCount('cashbox_transactions', 0);
    }

    public function test_empty_or_duplicate_selection_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $invoice = $this->invoice($admin);
        $this->actingAs($admin)->postJson(route('invoices.bulk-pay'), ['invoice_ids' => []])->assertUnprocessable();
        $this->postJson(route('invoices.bulk-pay'), ['invoice_ids' => [$invoice->id, $invoice->id]])->assertUnprocessable();
    }

    public function test_return_directions_and_overpaid_invoices_are_preserved(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $saleReturn = $this->invoice($admin, ['invoice_type' => 'sale_return']);
        $purchaseReturn = $this->invoice($admin, ['invoice_type' => 'purchase_return']);
        $credit = $this->invoice($admin, ['paid' => 25, 'remaining' => -5]);

        $this->actingAs($admin)->postJson(route('invoices.bulk-pay'), [
            'invoice_ids' => [$saleReturn->id, $purchaseReturn->id, $credit->id],
        ])->assertOk();

        $this->assertDatabaseHas('cashbox_transactions', ['invoice_id' => $saleReturn->id, 'type' => 'expense', 'amount_usd' => 20]);
        $this->assertDatabaseHas('cashbox_transactions', ['invoice_id' => $purchaseReturn->id, 'type' => 'income', 'amount_usd' => 20]);
        $this->assertDatabaseHas('invoices', ['id' => $credit->id, 'paid' => 25, 'remaining' => -5]);
        $this->assertDatabaseCount('cashbox_transactions', 2);
    }
}
