<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invoice_item_id')->nullable()->constrained('invoice_items')->nullOnDelete();
            $table->foreignId('purchase_batch_id')->nullable()->constrained('purchase_batches')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_type');
            $table->unsignedBigInteger('item_id');
            $table->integer('quantity')->default(0);
            $table->decimal('sale_unit_price', 14, 4)->default(0);
            $table->decimal('purchase_unit_cost', 14, 4)->default(0);
            $table->decimal('profit_amount', 14, 4)->default(0);
            $table->timestamp('allocation_date')->nullable();
            $table->timestamps();

            $table->index(['item_type', 'item_id']);
            $table->index(['supplier_id', 'allocation_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_allocations');
    }
};
