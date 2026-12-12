<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stationery_subcategories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // Add foreign key to stationeries table
        Schema::table('stationeries', function (Blueprint $table) {
            $table->foreignId('stationery_subcategory_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('stationery_subcategories')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stationeries', function (Blueprint $table) {
            $table->dropForeign(['stationery_subcategory_id']);
            $table->dropColumn('stationery_subcategory_id');
        });

        Schema::dropIfExists('stationery_subcategories');
    }
};
