<?php

namespace Tests\Feature\Cashbox;

use App\Models\CashboxTransaction;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ExternalPaymentCashboxBackfill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExternalPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_possible_existing_cash_payment_rolls_back_the_entire_backfill(): void
    {
        $person = Customer::create(['name' => 'Duplicate Check']);
        foreach ([20, 30] as $amount) {
            $person->balanceAdjustments()->create([
                'entry_type' => 'external_payment', 'direction' => 'credit',
                'amount' => $amount, 'date' => '2026-09-01', 'description' => 'Old payment',
            ]);
        }
        CashboxTransaction::create([
            'customer_id' => $person->id, 'type' => 'income', 'amount' => 30,
            'amount_usd' => 30, 'currency' => 'USD', 'date' => '2026-09-01',
        ]);
        $before = $person->fresh()->credit_balance;
        try {
            app(ExternalPaymentCashboxBackfill::class)->run(true);
            $this->fail('An ambiguous payment must stop the backfill.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('same-party, same-amount', $exception->getMessage());
        }
        $this->assertDatabaseCount('cashbox_transactions', 1);
        $this->assertEquals($before, $person->fresh()->credit_balance);
    }

    public function test_new_payments_settle_accounts_and_cash_once_and_can_be_deleted(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        foreach (['customer' => Customer::class, 'supplier' => Supplier::class] as $kind => $model) {
            $person = $model::create(['name' => 'External Payment Test']);
            $payload = ['amount' => 300, 'date' => '2026-09-01', 'description' => 'External debt',
                'entry_type' => $kind === 'customer' ? 'external_sale' : 'external_purchase'];
            $this->post(route($kind.'s.balance-adjustments.store', $person), $payload)->assertSessionHasNoErrors();
            $this->assertEquals(300, $person->fresh()->credit_balance);
            $this->assertDatabaseCount('cashbox_transactions', 0);

            $payload = array_merge($payload, ['entry_type' => 'external_payment', 'amount' => 100.125,
                'reference' => 'EXT-123', 'description' => str_repeat('Payment details ', 100)]);
            $this->post(route($kind.'s.balance-adjustments.store', $person), $payload)->assertSessionHasNoErrors();
            $cash = CashboxTransaction::sole();
            $this->assertSame($kind === 'customer' ? 'income' : 'expense', $cash->type);
            $this->assertEquals(199.875, $person->fresh()->credit_balance);
            $this->assertDatabaseMissing($kind.'_balance_adjustments', ['entry_type' => 'external_payment']);
            $this->assertSame('EXT-123', $cash->reference);

            $this->delete(route('cashbox.destroy', $cash))->assertSessionHasNoErrors();
            $this->assertEquals(300, $person->fresh()->credit_balance);
            $this->assertDatabaseCount('cashbox_transactions', 0);
        }
    }

    public function test_historical_backfill_preserves_balances_is_repeatable_and_deletes_from_either_side(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));
        $entries = [];
        foreach (['customer' => Customer::class, 'supplier' => Supplier::class] as $kind => $model) {
            $person = $model::create(['name' => 'Historical Payment Test']);
            $entry = $person->balanceAdjustments()->create([
                'entry_type' => 'external_payment', 'direction' => 'credit',
                'amount' => 100.125, 'date' => '2026-09-01', 'description' => 'Old payment',
            ]);
            $entries[$kind] = [$person, $entry];
        }
        $service = app(ExternalPaymentCashboxBackfill::class);
        $service->run();
        $this->assertDatabaseCount('cashbox_transactions', 0);
        $service->run(true);
        $this->assertSame(2, $service->run(true)['already_linked']);
        $this->assertDatabaseCount('cashbox_transactions', 2);
        $this->assertSame(0, CashboxTransaction::affectsAccountBalance()->count());

        foreach ($entries as $kind => [$person, $entry]) {
            $this->assertEquals(-100.125, $person->fresh()->credit_balance);
            $cash = CashboxTransaction::where($kind.'_balance_adjustment_id', $entry->id)->sole();
            $this->assertEquals(100.125, $cash->amount_usd);
            if ($kind === 'customer') {
                $this->delete(route('cashbox.destroy', $cash))->assertSessionHasNoErrors();
            } else {
                $this->delete(route('suppliers.balance-adjustments.destroy', [$person, $entry]))->assertSessionHasNoErrors();
            }
            $this->assertEquals(0, $person->fresh()->credit_balance);
            $this->assertDatabaseMissing('cashbox_transactions', ['id' => $cash->id]);
            $this->assertDatabaseMissing($kind.'_balance_adjustments', ['id' => $entry->id]);
        }
    }
}
