<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE invoice_items DROP CONSTRAINT IF EXISTS invoice_items_item_type_check');
        DB::statement("ALTER TABLE invoice_items ADD CONSTRAINT invoice_items_item_type_check CHECK (item_type IN ('book', 'stationery', 'book_collection'))");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasTable('invoice_items')) {
            return;
        }

        DB::statement('ALTER TABLE invoice_items DROP CONSTRAINT IF EXISTS invoice_items_item_type_check');
        DB::statement("ALTER TABLE invoice_items ADD CONSTRAINT invoice_items_item_type_check CHECK (item_type IN ('book', 'stationery'))");
    }
};
