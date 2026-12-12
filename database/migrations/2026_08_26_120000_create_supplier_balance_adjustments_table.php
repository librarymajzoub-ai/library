<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_balance_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('entry_type', ['external_purchase', 'external_payment', 'manual_debit', 'manual_credit']);
            $table->enum('direction', ['debit', 'credit']);
            $table->decimal('amount', 14, 3);
            $table->string('reference')->nullable();
            $table->text('description');
            $table->date('date');
            $table->timestamps();
            $table->index(['supplier_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_balance_adjustments');
    }
};
