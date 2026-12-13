<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('customer_name');
            $table->string('email')->nullable();
            $table->string('phone', 60);
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 24)->default('pending')->index();
            $table->decimal('total', 15, 3)->default(0);
            $table->timestamps();
        });

        Schema::create('online_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('online_order_id')->constrained('online_orders')->cascadeOnDelete();
            $table->string('item_type', 24);
            $table->unsignedBigInteger('item_id')->nullable();
            $table->string('product_name');
            $table->string('product_code')->nullable();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 15, 3);
            $table->decimal('line_total', 15, 3);
            $table->timestamps();
            $table->index(['item_type', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_order_items');
        Schema::dropIfExists('online_orders');
    }
};
