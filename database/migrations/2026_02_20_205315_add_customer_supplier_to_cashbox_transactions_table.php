<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('cashbox_transactions', function (Blueprint $table) {
             $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete()->after('invoice_id');
        $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete()->after('customer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cashbox_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        $table->dropConstrainedForeignId('supplier_id');
        });
    }
};
