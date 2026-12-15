<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Organisations (tenants), établissements, horaires, fermetures.
 * Voir docs/DATABASE.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name', 150);
            $table->string('legal_name', 200)->nullable();
            $table->string('legal_form', 100)->nullable();
            $table->string('rccm', 100)->nullable();
            $table->string('tax_id', 100)->nullable();
            // Identifiants réglementaires propres à un pays (extension future).
            $table->jsonb('regulatory')->default('{}');
            $table->char('country_code', 2);
            $table->string('city', 120);
            $table->string('address', 255);
            $table->string('phone', 32)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('logo_path')->nullable();
            $table->char('default_currency', 3);
            $table->string('default_timezone', 64);
            $table->string('default_locale', 10)->default('fr');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index('archived_at');
        });

        Schema::create('establishments', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('type', 32);
            $table->string('address', 255);
            $table->string('city', 120);
            $table->char('country_code', 2);
            $table->char('currency', 3);
            $table->string('timezone', 64);
            $table->string('locale', 10)->default('fr');
            $table->string('phone', 32)->nullable();
            // Services et configuration initiale.
            $table->boolean('offers_dine_in')->default(true);
            $table->boolean('offers_takeaway')->default(false);
            $table->boolean('offers_delivery')->default(false);
            $table->boolean('uses_table_management')->default(false);
            $table->boolean('uses_inventory')->default(false);
            $table->string('price_display', 3)->default('ttc');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['organization_id', 'id']); // cible des clés étrangères composites
            $table->index(['organization_id', 'is_active']);
        });
        DB::statement('create unique index establishments_org_name_unique on establishments (organization_id, lower(name))');
        DB::statement("alter table establishments add constraint establishments_price_display_check check (price_display in ('ttc', 'ht'))");
        DB::statement("alter table establishments add constraint establishments_type_check check (type in ('restaurant','maquis','bar','cafe','fast_food','pizzeria','bakery','ice_cream','grill','hotel_restaurant','other'))");

        Schema::create('opening_hours', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id');
            $table->foreignId('establishment_id');
            $table->unsignedTinyInteger('weekday'); // 1 = lundi … 7 = dimanche (ISO-8601)
            $table->time('opens_at');
            $table->time('closes_at');
            $table->timestamps();

            $table->foreign(['organization_id', 'establishment_id'])
                ->references(['organization_id', 'id'])->on('establishments')->cascadeOnDelete();
            $table->index(['establishment_id', 'weekday']);
        });
        DB::statement('alter table opening_hours add constraint opening_hours_weekday_check check (weekday between 1 and 7)');
        // closes_at <= opens_at autorisé : service se terminant après minuit.
        DB::statement('alter table opening_hours add constraint opening_hours_distinct_check check (closes_at <> opens_at)');

        Schema::create('closure_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id');
            $table->foreignId('establishment_id');
            $table->date('date');
            $table->string('reason', 150)->nullable();
            $table->timestamps();

            $table->foreign(['organization_id', 'establishment_id'])
                ->references(['organization_id', 'id'])->on('establishments')->cascadeOnDelete();
            $table->unique(['establishment_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('closure_days');
        Schema::dropIfExists('opening_hours');
        Schema::dropIfExists('establishments');
        Schema::dropIfExists('organizations');
    }
};
