<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->string('unit_name', 40)->default('Piece')->after('quantity');
            $table->unsignedInteger('unit_multiplier')->default(1)->after('unit_name');
            $table->integer('base_quantity')->default(0)->after('unit_multiplier');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->dropColumn(['unit_name', 'unit_multiplier', 'base_quantity']);
        });
    }
};
