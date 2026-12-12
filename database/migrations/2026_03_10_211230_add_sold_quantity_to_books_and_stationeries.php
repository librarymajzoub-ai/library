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
        // Add sold_quantity to books
        Schema::table('books', function (Blueprint $table) {
            $table->integer('sold_quantity')->default(0)->after('quantity');
        });

        // Add sold_quantity to stationeries
        Schema::table('stationeries', function (Blueprint $table) {
            $table->integer('sold_quantity')->default(0)->after('quantity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn('sold_quantity');
        });

        Schema::table('stationeries', function (Blueprint $table) {
            $table->dropColumn('sold_quantity');
        });
    }
};
