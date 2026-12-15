<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rôles, permissions, appartenances, affectations, invitations, onboarding, audit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('group', 32);
            $table->string('label', 150);
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 32)->unique();
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            // organization : droits sur toute l'organisation ; establishment : limité aux établissements affectés.
            $table->string('scope', 16);
            // Rang hiérarchique : on ne peut attribuer qu'un rôle de rang strictement inférieur au sien
            // (sauf propriétaire, qui peut nommer un autre propriétaire).
            $table->unsignedSmallInteger('rank');
            $table->boolean('is_system')->default(true);
            $table->timestamps();
        });
        DB::statement("alter table roles add constraint roles_scope_check check (scope in ('organization', 'establishment'))");

        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        Schema::create('organization_memberships', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            $table->boolean('all_establishments')->default(false);
            $table->timestamp('deactivated_at')->nullable();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['organization_id', 'user_id']);
            $table->unique(['organization_id', 'id']);
            $table->index(['user_id', 'deactivated_at']);
        });

        Schema::create('establishment_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id');
            $table->foreignId('membership_id');
            $table->foreignId('establishment_id');
            $table->timestamps();

            // Clés composites : impossible d'affecter un établissement d'une autre organisation.
            $table->foreign(['organization_id', 'membership_id'])
                ->references(['organization_id', 'id'])->on('organization_memberships')->cascadeOnDelete();
            $table->foreign(['organization_id', 'establishment_id'])
                ->references(['organization_id', 'id'])->on('establishments')->cascadeOnDelete();
            $table->unique(['membership_id', 'establishment_id']);
            $table->index('establishment_id');
        });

        Schema::create('invitations', function (Blueprint $table): void {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->string('email', 255);
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            $table->boolean('all_establishments')->default(false);
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_sent_at')->nullable();
            $table->unsignedSmallInteger('send_count')->default(0);
            $table->timestamps();

            $table->unique(['organization_id', 'id']);
            $table->index(['email']);
        });
        // Une seule invitation en attente par organisation et par adresse.
        DB::statement('create unique index invitations_pending_unique on invitations (organization_id, lower(email)) where accepted_at is null and revoked_at is null');

        Schema::create('invitation_establishments', function (Blueprint $table): void {
            $table->foreignId('organization_id');
            $table->foreignId('invitation_id');
            $table->foreignId('establishment_id');

            $table->foreign(['organization_id', 'invitation_id'])
                ->references(['organization_id', 'id'])->on('invitations')->cascadeOnDelete();
            $table->foreign(['organization_id', 'establishment_id'])
                ->references(['organization_id', 'id'])->on('establishments')->cascadeOnDelete();
            $table->primary(['invitation_id', 'establishment_id']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('current_organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->foreignId('current_establishment_id')->nullable()->constrained('establishments')->nullOnDelete();
        });

        Schema::create('onboarding_drafts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('step')->default(2);
            $table->jsonb('data')->default('{}');
            $table->foreignId('organization_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
        // Un seul brouillon non terminé par utilisateur.
        DB::statement('create unique index onboarding_drafts_open_unique on onboarding_drafts (user_id) where completed_at is null');

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            // Pas d'action ON DELETE : le journal est immuable (organisations archivées, jamais supprimées).
            $table->foreignId('organization_id')->nullable()->constrained();
            $table->foreignId('establishment_id')->nullable()->constrained();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('action', 64);
            $table->string('subject_type', 64)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->jsonb('context')->default('{}');
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['organization_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
        // Journal en insertion seule.
        DB::statement(<<<'SQL'
            create or replace function audit_logs_immutable() returns trigger language plpgsql as $$
            begin
                raise exception 'audit_logs est en insertion seule';
            end;
            $$
        SQL);
        DB::statement('create trigger audit_logs_no_update before update on audit_logs for each row execute function audit_logs_immutable()');
    }

    public function down(): void
    {
        DB::statement('drop trigger if exists audit_logs_no_update on audit_logs');
        DB::statement('drop function if exists audit_logs_immutable()');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('onboarding_drafts');
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('current_establishment_id');
            $table->dropConstrainedForeignId('current_organization_id');
        });
        Schema::dropIfExists('invitation_establishments');
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('establishment_assignments');
        Schema::dropIfExists('organization_memberships');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('permissions');
    }
};
