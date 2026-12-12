<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_discount_adjustments', function (Blueprint $table) {
            $table->string('adjustment_type', 20)
                ->default('discount')
                ->after('user_id');
            $table->unsignedBigInteger('reversed_adjustment_id')
                ->nullable()
                ->after('adjustment_type');

            $table->foreign('reversed_adjustment_id', 'sda_reversed_adjustment_fk')
                ->references('id')
                ->on('supplier_discount_adjustments')
                ->nullOnDelete();
            $table->index(['supplier_id', 'adjustment_type'], 'sda_supplier_type_idx');
        });
    }

    public function down(): void
    {
        Schema::table('supplier_discount_adjustments', function (Blueprint $table) {
            $table->dropIndex('sda_supplier_type_idx');
            $table->dropForeign('sda_reversed_adjustment_fk');
            $table->dropColumn(['adjustment_type', 'reversed_adjustment_id']);
        });
    }
};
