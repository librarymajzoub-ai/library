<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('inventory_sessions', 'recorded_at')) {
            Schema::table('inventory_sessions', function (Blueprint $table) {
                $table->timestamp('recorded_at')->nullable()->after('date');
            });
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::statement("UPDATE inventory_sessions SET recorded_at = COALESCE(created_at, date || ' 00:00:00') WHERE recorded_at IS NULL");
            return;
        }

        if (DB::getDriverName() === 'pgsql') {
            // PostgreSQL may store created_at as either timestamp with or without
            // time zone depending on the database that was created previously.
            // Cast both fallback values to the same timestamp type before COALESCE.
            DB::statement("UPDATE inventory_sessions SET recorded_at = COALESCE(created_at::timestamp, date::timestamp) WHERE recorded_at IS NULL");
            return;
        }

        DB::statement("UPDATE inventory_sessions SET recorded_at = COALESCE(created_at, CONCAT(date, ' 00:00:00')) WHERE recorded_at IS NULL");
    }

    public function down(): void
    {
        if (Schema::hasColumn('inventory_sessions', 'recorded_at')) {
            Schema::table('inventory_sessions', function (Blueprint $table) {
                $table->dropColumn('recorded_at');
            });
        }
    }
};
