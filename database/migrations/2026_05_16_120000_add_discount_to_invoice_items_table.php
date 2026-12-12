<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->decimal('discount', 5, 2)->default(0)->after('quantity');
        });

        DB::table('invoice_items')
            ->select(['id', 'invoice_id', 'quantity', 'sale_price', 'purchase_price', 'discount'])
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                $invoiceTypes = DB::table('invoices')
                    ->whereIn('id', collect($rows)->pluck('invoice_id')->all())
                    ->pluck('invoice_type', 'id');

                foreach ($rows as $row) {
                    $invoiceType = (string) ($invoiceTypes[$row->invoice_id] ?? '');
                    $usePurchasePrice = in_array($invoiceType, ['purchase', 'purchase_return'], true);
                    $unitPrice = (float) ($usePurchasePrice ? $row->purchase_price : $row->sale_price);
                    $grossSubtotal = (float) $row->quantity * $unitPrice;
                    $discountAmount = $grossSubtotal * ((float) $row->discount / 100);

                    DB::table('invoice_items')
                        ->where('id', $row->id)
                        ->update([
                            'subtotal' => round(max($grossSubtotal - $discountAmount, 0), 2),
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn('discount');
        });
    }
};
