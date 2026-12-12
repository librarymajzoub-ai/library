<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_collections', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('book_collection_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['book_collection_id', 'book_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE invoice_items MODIFY item_type ENUM('book','stationery','book_collection') NOT NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE invoice_items MODIFY item_type ENUM('book','stationery') NOT NULL");
        }
        Schema::dropIfExists('book_collection_items');
        Schema::dropIfExists('book_collections');
    }
};
