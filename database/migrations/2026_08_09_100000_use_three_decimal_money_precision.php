<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->decimal('purchase_price', 10, 3)->nullable()->change();
            $table->decimal('sale_price', 10, 3)->nullable()->change();
        });

        Schema::table('stationeries', function (Blueprint $table) {
            $table->decimal('purchase_price', 10, 3)->nullable()->change();
            $table->decimal('sale_price', 10, 3)->nullable()->change();
        });

        Schema::table('items', function (Blueprint $table) {
            $table->decimal('purchase_price', 12, 3)->default(0)->change();
            $table->decimal('sale_price', 12, 3)->default(0)->change();
        });

        Schema::table('product_units', function (Blueprint $table) {
            $table->decimal('purchase_price', 12, 3)->nullable()->change();
            $table->decimal('sale_price', 12, 3)->nullable()->change();
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->decimal('purchase_price', 12, 3)->nullable()->change();
            $table->decimal('sale_price', 12, 3)->nullable()->change();
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->decimal('price', 15, 3)->default(0)->change();
            $table->decimal('purchase_price', 12, 3)->default(0)->change();
            $table->decimal('sale_price', 12, 3)->default(0)->change();
            $table->decimal('subtotal', 15, 3)->default(0)->change();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('total', 15, 3)->nullable()->change();
            $table->decimal('paid', 12, 3)->default(0)->change();
            $table->decimal('remaining', 12, 3)->default(0)->change();
        });

        Schema::table('cashbox_transactions', function (Blueprint $table) {
            $table->decimal('amount', 12, 3)->change();
            $table->decimal('amount_usd', 15, 3)->nullable()->change();
        });

        Schema::table('supplier_transactions', function (Blueprint $table) {
            $table->decimal('amount', 12, 3)->change();
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->decimal('credit_balance', 12, 3)->default(0)->change();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->decimal('credit_balance', 15, 3)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->decimal('purchase_price', 10, 2)->nullable()->change();
            $table->decimal('sale_price', 10, 2)->nullable()->change();
        });

        Schema::table('stationeries', function (Blueprint $table) {
            $table->decimal('purchase_price', 10, 2)->nullable()->change();
            $table->decimal('sale_price', 10, 2)->nullable()->change();
        });

        Schema::table('items', function (Blueprint $table) {
            $table->decimal('purchase_price', 12, 2)->default(0)->change();
            $table->decimal('sale_price', 12, 2)->default(0)->change();
        });

        Schema::table('product_units', function (Blueprint $table) {
            $table->decimal('purchase_price', 12, 2)->nullable()->change();
            $table->decimal('sale_price', 12, 2)->nullable()->change();
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->decimal('purchase_price', 12, 2)->nullable()->change();
            $table->decimal('sale_price', 12, 2)->nullable()->change();
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->decimal('price', 15, 2)->default(0)->change();
            $table->decimal('purchase_price', 12, 2)->default(0)->change();
            $table->decimal('sale_price', 12, 2)->default(0)->change();
            $table->decimal('subtotal', 15, 2)->default(0)->change();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('total', 15, 2)->nullable()->change();
            $table->decimal('paid', 12, 2)->default(0)->change();
            $table->decimal('remaining', 12, 2)->default(0)->change();
        });

        Schema::table('cashbox_transactions', function (Blueprint $table) {
            $table->decimal('amount', 12, 2)->change();
            $table->decimal('amount_usd', 15, 2)->nullable()->change();
        });

        Schema::table('supplier_transactions', function (Blueprint $table) {
            $table->decimal('amount', 12, 2)->change();
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->decimal('credit_balance', 12, 2)->default(0)->change();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->decimal('credit_balance', 15, 2)->default(0)->change();
        });
    }
};
