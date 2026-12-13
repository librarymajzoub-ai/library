<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_school_id')->constrained('book_schools')->cascadeOnDelete();
            $table->foreignId('book_class_id')->constrained('book_classes')->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->timestamps();
            $table->unique(['book_school_id', 'book_class_id']);
        });

        Schema::create('book_list_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_list_id')->constrained('book_lists')->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['book_list_id', 'book_id']);
            $table->index(['book_list_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_list_items');
        Schema::dropIfExists('book_lists');
    }
};
