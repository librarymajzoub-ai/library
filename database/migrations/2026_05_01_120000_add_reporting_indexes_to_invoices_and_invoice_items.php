<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->index(['invoice_type', 'date'], 'invoices_type_date_idx');
            $table->index(['supplier_id', 'invoice_type', 'date'], 'invoices_supplier_type_date_idx');
            $table->index(['customer_id', 'invoice_type', 'date'], 'invoices_customer_type_date_idx');
        });

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->index(['item_type', 'item_id'], 'invoice_items_type_item_idx');
            $table->index(['item_type', 'item_id', 'invoice_id'], 'invoice_items_type_item_invoice_idx');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropIndex('invoice_items_type_item_invoice_idx');
            $table->dropIndex('invoice_items_type_item_idx');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex('invoices_customer_type_date_idx');
            $table->dropIndex('invoices_supplier_type_date_idx');
            $table->dropIndex('invoices_type_date_idx');
        });
    }
};
