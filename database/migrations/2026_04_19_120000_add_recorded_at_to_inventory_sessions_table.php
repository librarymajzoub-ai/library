<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_sessions', function (Blueprint $table) {
            $table->timestamp('recorded_at')->nullable()->after('date');
        });

        if (DB::getDriverName() === 'sqlite') {
            DB::statement("UPDATE inventory_sessions SET recorded_at = COALESCE(created_at, date || ' 00:00:00') WHERE recorded_at IS NULL");
            return;
        }

        DB::statement("UPDATE inventory_sessions SET recorded_at = COALESCE(created_at, CONCAT(date, ' 00:00:00')) WHERE recorded_at IS NULL");
    }

    public function down(): void
    {
        Schema::table('inventory_sessions', function (Blueprint $table) {
            $table->dropColumn('recorded_at');
        });
    }
};
