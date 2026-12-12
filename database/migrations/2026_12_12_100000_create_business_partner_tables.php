<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->uuid('creation_token')->nullable()->unique();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->boolean('is_customer')->default(false);
            $table->boolean('is_supplier')->default(false);
            $table->boolean('customer_role_active')->default(false);
            $table->boolean('supplier_role_active')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['is_customer', 'is_supplier']);
            $table->index(['is_active', 'name']);
        });

        Schema::create('partner_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->unique()->constrained('partners')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->unique()->constrained('customers')->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->unique()->constrained('suppliers')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('partner_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('partners')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->restrictOnDelete();
            $table->string('action', 80);
            $table->text('description');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['partner_id', 'created_at']);
            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_activity_logs');
        Schema::dropIfExists('partner_links');
        Schema::dropIfExists('partners');
    }
};
