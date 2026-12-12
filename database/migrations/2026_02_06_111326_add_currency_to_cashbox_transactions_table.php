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
            $table->string('currency')->default('LBP')->after('amount'); // USD or LBP
            $table->decimal('amount_usd', 15, 2)->nullable()->after('currency'); // store USD amount separately if needed

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cashbox_transactions', function (Blueprint $table) {
            $table->dropColumn(['currency', 'amount_usd']);
        });
    }
};
