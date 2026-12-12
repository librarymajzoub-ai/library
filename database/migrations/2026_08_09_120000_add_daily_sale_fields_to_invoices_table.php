<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->boolean('is_daily_sale')->default(false)->after('invoice_type');
            $table->date('daily_sale_date')->nullable()->after('is_daily_sale');
            $table->unique(['customer_id', 'daily_sale_date'], 'daily_sale_customer_date_unique');
            $table->index(['is_daily_sale', 'daily_sale_date']);
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique('daily_sale_customer_date_unique');
            $table->dropIndex(['is_daily_sale', 'daily_sale_date']);
            $table->dropColumn(['is_daily_sale', 'daily_sale_date']);
        });
    }
};
