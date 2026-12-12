<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cashbox_transactions', function (Blueprint $table) {
            // Match the amount and description accepted by external-entry forms.
            $table->decimal('amount', 14, 3)->change();
            $table->text('description')->nullable()->change();
            $table->unsignedBigInteger('customer_balance_adjustment_id')->nullable();
            $table->unsignedBigInteger('supplier_balance_adjustment_id')->nullable();
            $table->unique('customer_balance_adjustment_id', 'cb_customer_external_unique');
            $table->unique('supplier_balance_adjustment_id', 'cb_supplier_external_unique');
            $table->foreign('customer_balance_adjustment_id', 'cb_customer_external_fk')
                ->references('id')->on('customer_balance_adjustments')->cascadeOnDelete();
            $table->foreign('supplier_balance_adjustment_id', 'cb_supplier_external_fk')
                ->references('id')->on('supplier_balance_adjustments')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cashbox_transactions', function (Blueprint $table) {
            $table->dropForeign('cb_customer_external_fk');
            $table->dropForeign('cb_supplier_external_fk');
            $table->dropUnique('cb_customer_external_unique');
            $table->dropUnique('cb_supplier_external_unique');
            $table->dropColumn(['customer_balance_adjustment_id', 'supplier_balance_adjustment_id']);
            $table->decimal('amount', 12, 3)->change();
            $table->string('description')->nullable()->change();
        });
    }
};
