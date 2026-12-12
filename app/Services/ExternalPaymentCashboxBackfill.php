<?php

namespace App\Services;

use App\Models\CashboxTransaction;
use App\Models\CustomerBalanceAdjustment;
use App\Models\SupplierBalanceAdjustment;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ExternalPaymentCashboxBackfill
{
    public function run(bool $apply = false): array
    {
        return DB::transaction(function () use ($apply) {
            $before = $this->balances();
            $result = ['customer_count' => 0, 'supplier_count' => 0, 'income' => 0.0, 'expense' => 0.0, 'already_linked' => 0];

            foreach (['customer' => CustomerBalanceAdjustment::class, 'supplier' => SupplierBalanceAdjustment::class] as $kind => $model) {
                $partyKey = $kind.'_id';
                $linkKey = $kind.'_balance_adjustment_id';
                $type = $kind === 'customer' ? 'income' : 'expense';
                foreach ($model::where('entry_type', 'external_payment')->lockForUpdate()->get() as $entry) {
                    if (CashboxTransaction::where($linkKey, $entry->id)->exists()) {
                        $result['already_linked']++;
                        continue;
                    }
                    if ($entry->direction !== 'credit' || (float) $entry->amount <= 0) {
                        throw new RuntimeException("Review {$kind} external entry #{$entry->id}: unexpected payment direction or amount.");
                    }
                    $possibleDuplicate = CashboxTransaction::whereNull('invoice_id')
                        ->affectsAccountBalance()
                        ->where($partyKey, $entry->{$partyKey})
                        ->where('type', $type)
                        ->whereRaw('ABS(COALESCE(amount_usd, amount) - ?) < 0.0005', [$entry->amount])
                        ->exists();
                    if ($possibleDuplicate) {
                        throw new RuntimeException("Review {$kind} external entry #{$entry->id}: a same-party, same-amount cashbox payment already exists. No changes committed.");
                    }
                    if ($apply) {
                        CashboxTransaction::create([
                            $linkKey => $entry->id,
                            $partyKey => $entry->{$partyKey},
                            'type' => $type,
                            'amount' => $entry->amount,
                            'amount_usd' => $entry->amount,
                            'currency' => 'USD',
                            'date' => $entry->date,
                            'reference' => $entry->reference,
                            'description' => $entry->description,
                        ]);
                    }
                    $result[$kind.'_count']++;
                    $result[$type] += (float) $entry->amount;
                }
            }
            if ($this->balances() !== $before) {
                throw new RuntimeException('Account balances changed. Cashbox correction rolled back.');
            }
            $result['income'] = round($result['income'], 3);
            $result['expense'] = round($result['expense'], 3);
            return $result;
        });
    }

    private function balances(): array
    {
        $snapshot = [];
        foreach (['customer', 'supplier'] as $kind) {
            $snapshot[$kind] = DB::table($kind.'s')->orderBy('id')->pluck('credit_balance', 'id')->all();
            // Also verify the cash component used by account statements and reports.
            $snapshot[$kind.'_cash'] = CashboxTransaction::whereNull('invoice_id')
                ->affectsAccountBalance()->whereNotNull($kind.'_id')
                ->select($kind.'_id')
                ->selectRaw("SUM(CASE WHEN type = 'income' THEN COALESCE(amount_usd, amount) ELSE -COALESCE(amount_usd, amount) END) AS net_cash")
                ->groupBy($kind.'_id')->orderBy($kind.'_id')->pluck('net_cash', $kind.'_id')->all();
        }
        return $snapshot;
    }
}
