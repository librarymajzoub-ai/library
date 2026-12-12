<?php

namespace Tests\Feature\Invoices;

use App\Models\CashboxTransaction;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ReceiptPrinterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoicePrintAccountBalanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_invoice_and_receipt_match_overview_with_expenses_and_adjustments(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $customer = Customer::query()->create(['name' => 'Al Charek']);
        $invoice = $this->createInvoice($admin, ['customer_id' => $customer->id, 'invoice_type' => 'sale', 'total' => 21784.916, 'remaining' => 21784.916]);
        foreach (['income' => 19225.703, 'expense' => 1779] as $type => $amount) {
            CashboxTransaction::query()->create([
                'customer_id' => $customer->id, 'type' => $type, 'amount' => $amount,
                'amount_usd' => $amount, 'currency' => 'USD', 'date' => '2026-04-13',
                'description' => 'Customer transaction',
            ]);
        }
        $customer->balanceAdjustments()->create([
            'user_id' => $admin->id, 'entry_type' => 'manual_credit', 'direction' => 'credit',
            'amount' => 2445.069, 'date' => '2026-04-13', 'description' => 'Account adjustment',
        ]);

        $this->actingAs($admin);
        $overview = $this->get(route('customers.show', $customer))->assertOk();
        $this->assertEquals(114.144, $overview->viewData('summary')['balance']);
        foreach (['a4', 'large', 'receipt'] as $layout) {
            $print = $this->get(route('invoices.print', ['invoice' => $invoice->id, 'layout' => $layout]))->assertOk();
            $this->assertEquals(114.144, round($print->viewData('customerOutstandingBalance'), 3));
            $print->assertSee('114.144')->assertDontSee('1,893.144');
        }
        $receipt = (new \ReflectionMethod(ReceiptPrinterService::class, 'formatInvoice'))
            ->invoke(new ReceiptPrinterService(), $invoice);
        $this->assertMatchesRegularExpression('/Customer Bal\.\s+114\.144/', $receipt);
        $this->assertStringNotContainsString('1,893.144', $receipt);
    }

    public function test_supplier_invoice_and_receipt_include_manual_debits_and_credits(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $supplier = Supplier::query()->create(['name' => 'Print Supplier']);
        $invoice = $this->createInvoice($admin, ['supplier_id' => $supplier->id, 'invoice_type' => 'purchase', 'total' => 100, 'remaining' => 100]);
        foreach (['debit' => 20, 'credit' => 150] as $direction => $amount) {
            $supplier->balanceAdjustments()->create([
                'user_id' => $admin->id, 'entry_type' => 'manual_'.$direction,
                'direction' => $direction, 'amount' => $amount, 'date' => '2026-04-13',
                'description' => 'Account adjustment',
            ]);
        }
        $this->actingAs($admin);
        $overview = $this->get(route('suppliers.show', $supplier))->assertOk();
        $this->assertEquals(-30, $overview->viewData('summary')['balance']);
        $print = $this->get(route('invoices.print', $invoice))->assertOk();
        $this->assertEquals(-30, $print->viewData('supplierOutstandingBalance'));
        $receipt = (new \ReflectionMethod(ReceiptPrinterService::class, 'formatInvoice'))
            ->invoke(new ReceiptPrinterService(), $invoice);
        $this->assertMatchesRegularExpression('/Supp\. Owes Us\s+30\.000/', $receipt);
    }

    private function createInvoice(User $user, array $attributes): Invoice
    {
        return Invoice::query()->create($attributes + [
            'payment_type' => 'on_account', 'currency' => 'USD', 'exchange_rate' => 1,
            'discount' => 0, 'paid' => 0, 'date' => '2026-04-13', 'user_id' => $user->id,
        ]);
    }
}
