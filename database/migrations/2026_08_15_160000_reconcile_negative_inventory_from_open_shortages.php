<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('out_of_stock_alerts')) {
            return;
        }

        DB::table('out_of_stock_alerts')
            ->whereNull('resolved_at')
            ->where('pending_quantity', '>', 0)
            ->select('item_type', 'item_id', DB::raw('SUM(pending_quantity) as pending_quantity'))
            ->groupBy('item_type', 'item_id')
            ->orderBy('item_type')
            ->orderBy('item_id')
            ->each(function ($shortage): void {
                $table = $shortage->item_type === 'book'
                    ? 'books'
                    : ($shortage->item_type === 'stationery' ? 'stationeries' : null);

                if (! $table || ! Schema::hasTable($table)) {
                    return;
                }

                // Before this change oversold inventory was clamped at zero.
                // Do not touch an already-negative row, which is already using
                // the corrected accounting behavior.
                DB::table($table)
                    ->where('id', $shortage->item_id)
                    ->where('quantity', '>=', 0)
                    ->decrement('quantity', (int) $shortage->pending_quantity);
            });
    }

    public function down(): void
    {
        // Inventory may have moved after this reconciliation, so automatically
        // adding quantities back during rollback would corrupt current stock.
    }
};
