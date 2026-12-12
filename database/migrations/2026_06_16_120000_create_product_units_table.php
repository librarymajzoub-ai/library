<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->enum('item_type', ['book', 'stationery']);
            $table->unsignedBigInteger('item_id');
            $table->string('name', 40);
            $table->unsignedInteger('multiplier')->default(1);
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->decimal('purchase_price', 12, 2)->nullable();
            $table->boolean('can_sell')->default(true);
            $table->boolean('can_purchase')->default(true);
            $table->boolean('is_default_sale')->default(false);
            $table->boolean('is_default_purchase')->default(false);
            $table->timestamps();

            $table->unique(['item_type', 'item_id', 'name']);
            $table->index(['item_type', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_units');
    }
};
