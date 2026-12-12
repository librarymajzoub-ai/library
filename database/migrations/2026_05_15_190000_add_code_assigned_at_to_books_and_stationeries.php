<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->timestamp('code_assigned_at')->nullable()->after('code');
        });

        Schema::table('stationeries', function (Blueprint $table) {
            $table->timestamp('code_assigned_at')->nullable()->after('code');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('code_assigned_at');
        });

        Schema::table('stationeries', function (Blueprint $table) {
            $table->dropColumn('code_assigned_at');
        });
    }
};
