<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('missing_product_image_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_type', 20);
            $table->unsignedBigInteger('product_id');
            $table->string('image_url', 2048)->nullable();
            $table->string('source_path')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->index(['product_type', 'product_id', 'status'], 'missing_image_task_product_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('missing_product_image_tasks');
    }
};
