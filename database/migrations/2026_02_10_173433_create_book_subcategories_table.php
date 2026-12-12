<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_subcategories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // Add column to books
        Schema::table('books', function (Blueprint $table) {
            $table->foreignId('book_subcategory_id')
                  ->nullable()
                  ->after('title')
                  ->constrained('book_subcategories')
                  ->nullOnDelete(); // If subcategory is deleted, set null
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropForeign(['book_subcategory_id']);
            $table->dropColumn('book_subcategory_id');
        });

        Schema::dropIfExists('book_subcategories');
    }
};
