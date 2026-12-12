<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class LegacyApplicationReconciliation
{
    private const LEGACY_TABLES = [
        'books',
        'stationeries',
        'book_collections',
        'book_collection_items',
        'items',
        'invoices',
        'invoice_items',
        'inventory_sessions',
        'inventory_items',
        'product_units',
        'out_of_stock_alerts',
        'purchase_batches',
        'sale_allocations',
        'cashbox_transactions',
        'customers',
        'suppliers',
        'customer_balance_adjustments',
        'supplier_balance_adjustments',
        'supplier_discount_adjustments',
        'supplier_discount_adjustment_lines',
        'supplier_discount_adjustment_impacts',
        'supplier_transactions',
        'currencies',
        'settings',
    ];

    public function capture(): array
    {
        $tables = [];
        foreach (self::LEGACY_TABLES as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $tables[$table] = [
                'count' => DB::table($table)->count(),
                'sha256' => $this->hashTable($table),
            ];
        }

        return [
            'format_version' => 1,
            'database_driver' => DB::connection()->getDriverName(),
            'database_name' => DB::connection()->getDatabaseName(),
            'captured_at' => now()->toIso8601String(),
            'tables' => $tables,
            'product_totals' => $this->productTotals(),
            'invoice_totals' => $this->invoiceTotals(),
            'inventory_totals' => $this->inventoryTotals(),
            'financial_balances' => $this->financialBalances(),
            'costing_totals' => $this->costingTotals(),
            'report_totals' => $this->reportTotals(),
        ];
    }

    public function compare(array $before, array $after): array
    {
        $ignored = ['captured_at', 'database_name'];
        $beforeComparable = collect($before)->except($ignored)->all();
        $afterComparable = collect($after)->except($ignored)->all();
        $differences = $this->differences($beforeComparable, $afterComparable);

        return [
            'matches' => $differences === [],
            'difference_count' => count($differences),
            'differences' => $differences,
        ];
    }

    private function hashTable(string $table): string
    {
        $columns = Schema::getColumnListing($table);
        sort($columns);
        $context = hash_init('sha256');
        $query = DB::table($table)->select($columns);

        if (in_array('id', $columns, true)) {
            $query->orderBy('id');
        } elseif ($columns !== []) {
            foreach ($columns as $column) {
                $query->orderBy($column);
            }
        }

        foreach ($query->cursor() as $row) {
            $values = (array) $row;
            ksort($values);
            hash_update($context, json_encode($values, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION)."\n");
        }

        return hash_final($context);
    }

    private function productTotals(): array
    {
        return [
            'books' => $this->aggregate('books', ['quantity', 'sold_quantity', 'purchase_price', 'sale_price']),
            'stationeries' => $this->aggregate('stationeries', ['quantity', 'sold_quantity', 'purchase_price', 'sale_price']),
            'book_collections' => $this->aggregate('book_collections', []),
            'book_collection_components' => $this->aggregate('book_collection_items', ['quantity']),
        ];
    }

    private function invoiceTotals(): array
    {
        $invoices = DB::table('invoices')
            ->select('invoice_type')
            ->selectRaw('COUNT(*) as row_count')
            ->selectRaw('COALESCE(SUM(total), 0) as total')
            ->selectRaw('COALESCE(SUM(paid), 0) as paid')
            ->selectRaw('COALESCE(SUM(remaining), 0) as remaining')
            ->selectRaw('COALESCE(SUM(discount), 0) as discount')
            ->groupBy('invoice_type')
            ->orderBy('invoice_type')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->invoice_type => [
                'count' => (int) $row->row_count,
                'total' => (string) $row->total,
                'paid' => (string) $row->paid,
                'remaining' => (string) $row->remaining,
                'discount' => (string) $row->discount,
            ]])
            ->all();

        return [
            'by_type' => $invoices,
            'items' => $this->aggregate('invoice_items', [
                'quantity', 'base_quantity', 'subtotal', 'sale_price', 'purchase_price', 'discount',
            ]),
            'zero_base_quantity_count' => DB::table('invoice_items')->where('base_quantity', 0)->count(),
        ];
    }

    private function inventoryTotals(): array
    {
        return [
            'sessions' => $this->aggregate('inventory_sessions', []),
            'items' => $this->aggregate('inventory_items', ['quantity', 'sale_price', 'purchase_price']),
            'product_units' => $this->aggregate('product_units', ['multiplier', 'sale_price', 'purchase_price']),
            'stock_alerts' => $this->aggregate('out_of_stock_alerts', [
                'pending_quantity', 'last_shortage_quantity', 'stock_before',
            ]),
        ];
    }

    private function financialBalances(): array
    {
        return [
            'customers' => $this->aggregate('customers', ['credit_balance']),
            'suppliers' => $this->aggregate('suppliers', ['credit_balance']),
            'cashbox' => DB::table('cashbox_transactions')
                ->select('type')
                ->selectRaw('COUNT(*) as row_count')
                ->selectRaw('COALESCE(SUM(amount), 0) as amount')
                ->selectRaw('COALESCE(SUM(amount_usd), 0) as amount_usd')
                ->groupBy('type')
                ->orderBy('type')
                ->get()
                ->mapWithKeys(fn ($row) => [$row->type => [
                    'count' => (int) $row->row_count,
                    'amount' => (string) $row->amount,
                    'amount_usd' => (string) $row->amount_usd,
                ]])
                ->all(),
            'customer_adjustments' => $this->aggregate('customer_balance_adjustments', ['amount']),
            'supplier_adjustments' => $this->aggregate('supplier_balance_adjustments', ['amount']),
            'supplier_discounts' => $this->aggregate('supplier_discount_adjustments', ['total_amount']),
        ];
    }

    private function costingTotals(): array
    {
        return [
            'purchase_batches' => $this->aggregate('purchase_batches', [
                'quantity', 'remaining_quantity', 'unit_cost',
            ]),
            'sale_allocations' => $this->aggregate('sale_allocations', [
                'quantity', 'sale_unit_price', 'purchase_unit_cost', 'profit_amount',
            ]),
            'supplier_discount_lines' => $this->aggregate('supplier_discount_adjustment_lines', [
                'quantity', 'original_unit_cost', 'unit_discount_amount', 'adjusted_unit_cost', 'line_total_discount',
            ]),
            'supplier_discount_impacts' => $this->aggregate('supplier_discount_adjustment_impacts', [
                'affected_sold_quantity', 'affected_remaining_quantity', 'unit_cost_delta',
                'realized_cogs_delta', 'inventory_value_delta',
            ]),
        ];
    }

    private function reportTotals(): array
    {
        $invoiceTotals = DB::table('invoices')
            ->selectRaw("COALESCE(SUM(CASE WHEN invoice_type = 'sale' THEN total WHEN invoice_type = 'sale_return' THEN -total ELSE 0 END), 0) as net_sales")
            ->selectRaw("COALESCE(SUM(CASE WHEN invoice_type = 'purchase' THEN total WHEN invoice_type = 'purchase_return' THEN -total ELSE 0 END), 0) as net_purchases")
            ->first();

        $cashTotals = DB::table('cashbox_transactions')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'income' THEN COALESCE(amount_usd, amount) ELSE 0 END), 0) as cash_in")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'expense' THEN COALESCE(amount_usd, amount) ELSE 0 END), 0) as cash_out")
            ->first();

        $allocations = DB::table('sale_allocations')
            ->selectRaw('COALESCE(SUM(quantity * purchase_unit_cost), 0) as cogs')
            ->selectRaw('COALESCE(SUM(profit_amount), 0) as gross_profit')
            ->first();

        return [
            'net_sales' => (string) $invoiceTotals->net_sales,
            'net_purchases' => (string) $invoiceTotals->net_purchases,
            'cash_in' => (string) $cashTotals->cash_in,
            'cash_out' => (string) $cashTotals->cash_out,
            'net_cash' => (string) ((float) $cashTotals->cash_in - (float) $cashTotals->cash_out),
            'allocation_cogs' => (string) $allocations->cogs,
            'allocation_gross_profit' => (string) $allocations->gross_profit,
        ];
    }

    private function aggregate(string $table, array $columns): array
    {
        if (! Schema::hasTable($table)) {
            return ['count' => 0];
        }

        $query = DB::table($table)->selectRaw('COUNT(*) as row_count');
        foreach ($columns as $column) {
            $query->selectRaw("COALESCE(SUM({$column}), 0) as sum_{$column}");
        }
        $row = $query->first();
        $result = ['count' => (int) $row->row_count];
        foreach ($columns as $column) {
            $result['sum_'.$column] = (string) $row->{'sum_'.$column};
        }

        return $result;
    }

    private function differences(mixed $before, mixed $after, string $path = ''): array
    {
        if (! is_array($before) || ! is_array($after)) {
            return $before === $after ? [] : [[
                'path' => $path,
                'before' => $before,
                'after' => $after,
            ]];
        }

        $differences = [];
        foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $key) {
            $childPath = $path === '' ? (string) $key : $path.'.'.$key;
            if (! array_key_exists($key, $before) || ! array_key_exists($key, $after)) {
                $differences[] = [
                    'path' => $childPath,
                    'before' => $before[$key] ?? null,
                    'after' => $after[$key] ?? null,
                ];

                continue;
            }

            $differences = array_merge(
                $differences,
                $this->differences($before[$key], $after[$key], $childPath)
            );
        }

        return $differences;
    }
}
