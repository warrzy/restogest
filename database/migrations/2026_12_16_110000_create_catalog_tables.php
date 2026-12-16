<?php

declare(strict_types=1);

use App\Domain\Identity\Actions\SyncAccessControl;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P4-1 — Catalogue : taux de taxe, catégories, produits, variantes, suppléments.
 * Montants en unités mineures (bigint), taux en points de base (entiers).
 * Clés étrangères composites (organization_id, id) : aucune référence croisée
 * entre organisations possible au niveau de la base.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_rates', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('name', 60);
            $table->unsignedSmallInteger('rate_bp'); // 1800 = 18,00 %
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->unique(['organization_id', 'id']);
            $table->unique(['organization_id', 'name']);
        });
        DB::statement('ALTER TABLE tax_rates ADD CONSTRAINT tax_rates_rate_range CHECK (rate_bp BETWEEN 0 AND 10000)');
        DB::statement('CREATE UNIQUE INDEX tax_rates_one_default ON tax_rates (organization_id) WHERE is_default');

        Schema::create('catalog_categories', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->string('color', 16)->default('emerald');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['organization_id', 'id']);
            $table->unique(['organization_id', 'name']);
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('tax_rate_id')->nullable();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('sku', 60)->nullable();
            $table->bigInteger('price_minor');
            $table->char('currency', 3);
            $table->boolean('is_available')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['organization_id', 'id']);
            $table->unique(['organization_id', 'sku']);
            $table->index(['organization_id', 'category_id']);
            $table->foreign(['organization_id', 'category_id'])->references(['organization_id', 'id'])->on('catalog_categories')->restrictOnDelete();
            $table->foreign(['organization_id', 'tax_rate_id'])->references(['organization_id', 'id'])->on('tax_rates')->restrictOnDelete();
        });
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_non_negative CHECK (price_minor >= 0)');

        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('product_id');
            $table->string('name', 60);
            $table->bigInteger('price_minor');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->foreign(['organization_id', 'product_id'])->references(['organization_id', 'id'])->on('products')->cascadeOnDelete();
            $table->unique(['product_id', 'name']);
        });
        DB::statement('ALTER TABLE product_variants ADD CONSTRAINT product_variants_price_non_negative CHECK (price_minor >= 0)');

        Schema::create('option_groups', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('name', 80);
            $table->unsignedSmallInteger('min_select')->default(0);
            $table->unsignedSmallInteger('max_select')->default(1);
            $table->timestamps();
            $table->unique(['organization_id', 'id']);
            $table->unique(['organization_id', 'name']);
        });
        DB::statement('ALTER TABLE option_groups ADD CONSTRAINT option_groups_bounds CHECK (max_select >= 1 AND min_select <= max_select)');

        Schema::create('options', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('option_group_id');
            $table->string('name', 80);
            $table->bigInteger('price_delta_minor')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->foreign(['organization_id', 'option_group_id'])->references(['organization_id', 'id'])->on('option_groups')->cascadeOnDelete();
        });
        DB::statement('ALTER TABLE options ADD CONSTRAINT options_price_non_negative CHECK (price_delta_minor >= 0)');

        Schema::create('product_option_group', function (Blueprint $table): void {
            $table->unsignedBigInteger('organization_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('option_group_id');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->primary(['product_id', 'option_group_id']);
            $table->foreign(['organization_id', 'product_id'])->references(['organization_id', 'id'])->on('products')->cascadeOnDelete();
            $table->foreign(['organization_id', 'option_group_id'])->references(['organization_id', 'id'])->on('option_groups')->cascadeOnDelete();
        });

        (new SyncAccessControl)->handle();
    }

    public function down(): void
    {
        foreach (['product_option_group', 'options', 'option_groups', 'product_variants', 'products', 'catalog_categories', 'tax_rates'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
