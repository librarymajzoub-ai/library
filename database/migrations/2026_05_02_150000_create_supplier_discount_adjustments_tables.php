<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_discount_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('total_amount', 14, 4)->default(0);
            $table->timestamp('date');
            $table->timestamps();
        });

        Schema::create('supplier_discount_adjustment_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('supplier_discount_adjustment_id');
            $table->unsignedBigInteger('purchase_invoice_id');
            $table->unsignedBigInteger('invoice_item_id');
            $table->enum('item_type', ['book', 'stationery']);
            $table->unsignedBigInteger('item_id');
            $table->unsignedInteger('quantity');
            $table->decimal('original_unit_cost', 14, 4);
            $table->decimal('unit_discount_amount', 14, 4);
            $table->decimal('adjusted_unit_cost', 14, 4);
            $table->decimal('line_total_discount', 14, 4);
            $table->timestamps();

            $table->foreign('supplier_discount_adjustment_id', 'sda_lines_adjustment_fk')
                ->references('id')
                ->on('supplier_discount_adjustments')
                ->cascadeOnDelete();
            $table->foreign('purchase_invoice_id', 'sda_lines_invoice_fk')
                ->references('id')
                ->on('invoices')
                ->restrictOnDelete();
            $table->foreign('invoice_item_id', 'sda_lines_item_fk')
                ->references('id')
                ->on('invoice_items')
                ->restrictOnDelete();
            $table->index(['invoice_item_id', 'item_type', 'item_id'], 'supplier_discount_adjustment_lines_invoice_item_idx');
        });

        Schema::create('supplier_discount_adjustment_impacts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('supplier_discount_adjustment_id');
            $table->unsignedBigInteger('supplier_discount_adjustment_line_id');
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('purchase_invoice_id');
            $table->unsignedBigInteger('invoice_item_id');
            $table->unsignedBigInteger('purchase_batch_id')->nullable();
            $table->enum('item_type', ['book', 'stationery']);
            $table->unsignedBigInteger('item_id');
            $table->unsignedInteger('affected_sold_quantity')->default(0);
            $table->unsignedInteger('affected_remaining_quantity')->default(0);
            $table->decimal('unit_cost_delta', 14, 4)->default(0);
            $table->decimal('realized_cogs_delta', 14, 4)->default(0);
            $table->decimal('inventory_value_delta', 14, 4)->default(0);
            $table->timestamp('impact_date');
            $table->timestamps();

            $table->foreign('supplier_discount_adjustment_id', 'sda_impacts_adjustment_fk')
                ->references('id')
                ->on('supplier_discount_adjustments')
                ->cascadeOnDelete();
            $table->foreign('supplier_discount_adjustment_line_id', 'sda_impacts_line_fk')
                ->references('id')
                ->on('supplier_discount_adjustment_lines')
                ->cascadeOnDelete();
            $table->foreign('supplier_id', 'sda_impacts_supplier_fk')
                ->references('id')
                ->on('suppliers')
                ->cascadeOnDelete();
            $table->foreign('purchase_invoice_id', 'sda_impacts_invoice_fk')
                ->references('id')
                ->on('invoices')
                ->restrictOnDelete();
            $table->foreign('invoice_item_id', 'sda_impacts_item_fk')
                ->references('id')
                ->on('invoice_items')
                ->restrictOnDelete();
            $table->foreign('purchase_batch_id', 'sda_impacts_batch_fk')
                ->references('id')
                ->on('purchase_batches')
                ->nullOnDelete();
            $table->index(['supplier_id', 'impact_date'], 'supplier_discount_adjustment_impacts_supplier_date_idx');
            $table->index(['item_type', 'item_id'], 'supplier_discount_adjustment_impacts_item_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_discount_adjustment_impacts');
        Schema::dropIfExists('supplier_discount_adjustment_lines');
        Schema::dropIfExists('supplier_discount_adjustments');
    }
};
