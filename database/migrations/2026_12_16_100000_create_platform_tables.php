<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P3 — Super administration : sécurité des comptes de plateforme, suspension
 * des organisations, offres, abonnements, CMS, paramètres, journal des
 * e-mails, intégrations et accès support temporaires.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('two_factor_secret')->nullable();
            $table->text('two_factor_recovery_codes')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->timestamp('sessions_revoked_at')->nullable();
            $table->string('deactivation_reason', 500)->nullable();
            $table->index('is_platform_admin');
        });

        Schema::table('organizations', function (Blueprint $table): void {
            $table->timestamp('suspended_at')->nullable();
            $table->string('suspension_reason', 500)->nullable();
            $table->index('suspended_at');
        });

        Schema::create('plans', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            // Montants en unités mineures ; null = tarif à définir (jamais de flottant).
            $table->bigInteger('price_monthly_minor')->nullable();
            $table->bigInteger('price_yearly_minor')->nullable();
            $table->char('currency', 3);
            $table->unsignedSmallInteger('trial_days')->default(0);
            // Limites : null = illimité (explicite).
            $table->unsignedInteger('max_establishments')->nullable();
            $table->unsignedInteger('max_users')->nullable();
            $table->unsignedInteger('max_registers')->nullable();
            $table->unsignedInteger('max_products')->nullable();
            $table->unsignedInteger('storage_mb')->nullable();
            $table->jsonb('features')->default('[]');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_public')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });
        DB::statement('ALTER TABLE plans ADD CONSTRAINT plans_prices_non_negative CHECK ((price_monthly_minor IS NULL OR price_monthly_minor >= 0) AND (price_yearly_minor IS NULL OR price_yearly_minor >= 0))');

        Schema::create('subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('plan_version');
            $table->string('status', 16);
            $table->string('billing_cycle', 8);
            $table->bigInteger('price_minor')->nullable();
            $table->char('currency', 3);
            // Conditions figées de l'offre au moment de la souscription.
            $table->jsonb('terms');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('past_due_since')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('trial_reminder_sent_at')->nullable();
            $table->boolean('had_trial')->default(false);
            $table->timestamp('converted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'trial_ends_at']);
            $table->index(['status', 'current_period_end']);
        });
        DB::statement("ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_status_check CHECK (status IN ('trialing','active','past_due','suspended','canceled','expired'))");
        DB::statement("ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_cycle_check CHECK (billing_cycle IN ('free','monthly','yearly'))");
        DB::statement("CREATE UNIQUE INDEX subscriptions_one_current ON subscriptions (organization_id) WHERE status IN ('trialing','active','past_due','suspended')");

        Schema::create('subscription_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('type', 40);
            $table->string('from_status', 16)->nullable();
            $table->string('to_status', 16)->nullable();
            $table->jsonb('data')->default('{}');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['organization_id', 'created_at']);
        });

        Schema::create('site_revisions', function (Blueprint $table): void {
            $table->id();
            $table->string('status', 12);
            $table->jsonb('content');
            $table->string('label', 150)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'id']);
        });
        DB::statement("ALTER TABLE site_revisions ADD CONSTRAINT site_revisions_status_check CHECK (status IN ('draft','published','archived'))");
        DB::statement("CREATE UNIQUE INDEX site_revisions_one_draft ON site_revisions ((1)) WHERE status = 'draft'");
        DB::statement("CREATE UNIQUE INDEX site_revisions_one_published ON site_revisions ((1)) WHERE status = 'published'");

        Schema::create('site_media', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('path');
            $table->string('original_name', 255);
            $table->string('mime', 100);
            $table->unsignedInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt', 255)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('platform_settings', function (Blueprint $table): void {
            $table->string('group', 40)->primary();
            $table->jsonb('values')->default('{}');
            // Secrets chiffrés (Crypt), jamais renvoyés à l'interface.
            $table->text('secrets')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('mail_logs', function (Blueprint $table): void {
            $table->id();
            $table->uuid('message_key')->nullable()->index();
            $table->string('mailer', 30);
            $table->string('to', 500);
            $table->string('subject', 255)->nullable();
            $table->string('template', 120)->nullable();
            $table->string('status', 12);
            $table->boolean('sandbox')->default(false);
            $table->text('error')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('organization_integrations', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->string('connector', 40);
            $table->string('status', 12);
            $table->text('config')->nullable();
            $table->timestamp('enabled_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_error')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['organization_id', 'connector']);
        });
        DB::statement("ALTER TABLE organization_integrations ADD CONSTRAINT organization_integrations_status_check CHECK (status IN ('inactive','pending','active','error','revoked'))");

        Schema::create('integration_sync_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_integration_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 8);
            $table->string('status', 12);
            $table->string('message', 500)->nullable();
            $table->jsonb('data')->default('{}');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('support_access_grants', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('reason', 500);
            $table->string('ticket_reference', 100)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['organization_id', 'user_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        foreach (['support_access_grants', 'integration_sync_logs', 'organization_integrations', 'mail_logs',
            'platform_settings', 'site_media', 'site_revisions', 'subscription_events', 'subscriptions', 'plans'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropIndex(['suspended_at']);
            $table->dropColumn(['suspended_at', 'suspension_reason']);
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['is_platform_admin']);
            $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'sessions_revoked_at', 'deactivation_reason']);
        });
    }
};
