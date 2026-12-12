<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('product_type', 32)->index();
            $table->string('display_name');
            $table->string('code')->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_historical_tombstone')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('product_legacy_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('legacy_type', 32);
            $table->unsignedBigInteger('legacy_id');
            $table->timestamps();

            $table->unique('product_id', 'product_legacy_keys_product_unique');
            $table->unique(['legacy_type', 'legacy_id'], 'product_legacy_keys_identity_unique');
        });

        Schema::create('product_classifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('product_classifications')->nullOnDelete();
            $table->string('scope', 32)->index();
            $table->string('code', 160)->unique();
            $table->string('name');
            $table->string('source_type', 64)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['source_type', 'source_id'], 'product_classifications_source_unique');
            $table->index(['parent_id', 'position'], 'product_classifications_tree_index');
        });

        Schema::create('product_classification_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('product_classification_id');
            $table->string('assignment_source', 32)->default('manual');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->foreign('product_classification_id', 'pca_classification_fk')
                ->references('id')
                ->on('product_classifications')
                ->cascadeOnDelete();

            $table->unique(
                ['product_id', 'product_classification_id'],
                'product_classification_assignments_unique'
            );
            $table->index(
                ['product_classification_id', 'assignment_source'],
                'product_classification_assignments_lookup'
            );
        });

        Schema::create('publishers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('normalized_name')->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('product_publisher', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('publisher_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['product_id', 'publisher_id'], 'product_publisher_unique');
            $table->index(['publisher_id', 'is_primary'], 'product_publisher_lookup');
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('normalized_name')->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('brand_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['product_id', 'brand_id'], 'brand_product_unique');
            $table->index(['brand_id', 'is_primary'], 'brand_product_lookup');
        });

        Schema::create('product_attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('attribute_key', 64);
            $table->string('attribute_value');
            $table->string('normalized_value')->nullable();
            $table->string('attribute_source', 32)->default('manual');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->unique(
                ['product_id', 'attribute_key', 'attribute_value'],
                'product_attributes_value_unique'
            );
            $table->index(
                ['attribute_key', 'normalized_value'],
                'product_attributes_lookup'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_attributes');
        Schema::dropIfExists('brand_product');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('product_publisher');
        Schema::dropIfExists('publishers');
        Schema::dropIfExists('product_classification_assignments');
        Schema::dropIfExists('product_classifications');
        Schema::dropIfExists('product_legacy_keys');
        Schema::dropIfExists('products');
    }
};
