<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Platform\Models\SupportAccessGrant;
use App\Domain\Platform\Notifications\OrganizationStatusNotification;
use Illuminate\Support\Facades\Notification;

it('suspend une organisation sans toucher à ses données puis la réactive', function (): void {
    Notification::fake();
    $t = tenant('Le Baobab', ['Centre', 'Zogona']);

    asPlatformAdmin()->post("/super-admin/entreprises/{$t['organization']->ulid}/suspendre", ['reason' => 'Impayé constaté'])
        ->assertSessionHasNoErrors();
    expect($t['organization']->fresh()?->suspended_at)->not->toBeNull();
    Notification::assertSentTo($t['owner'], OrganizationStatusNotification::class, fn ($n) => $n->kind === 'suspended');

    // Le propriétaire ne peut plus utiliser l'espace de gestion ; ses données restent intactes.
    $this->actingAs($t['owner'])->get('/app')->assertRedirect(route('account.suspended'));
    $this->actingAs($t['owner'])->get('/app/etablissements')->assertRedirect(route('account.suspended'));
    $this->actingAs($t['owner'])->get('/organisation-suspendue')->assertOk();
    expect($t['organization']->establishments()->count())->toBe(2);

    asPlatformAdmin()->post("/super-admin/entreprises/{$t['organization']->ulid}/reactiver")->assertSessionHasNoErrors();
    $this->actingAs($t['owner'])->get('/app')->assertOk();
    expect(AuditLog::query()->where('action', 'organization.suspended')->exists())->toBeTrue();
});

it('liste, filtre et exporte les entreprises (champs administratifs uniquement)', function (): void {
    tenant('Alpha Grill');
    $b = tenant('Beta Café');
    $b['organization']->forceFill(['suspended_at' => now()])->save();

    asPlatformAdmin()->get('/super-admin/entreprises?status=suspended')->assertOk()
        ->assertInertia(fn ($p) => $p->component('super-admin/organizations/Index')->where('organizations.total', 1)
            ->where('organizations.data.0.name', 'Beta Café'));

    $csv = asPlatformAdmin()->get('/super-admin/entreprises/export')->assertOk()->streamedContent();
    expect($csv)->toContain('Alpha Grill')->toContain('Beta Café')->not->toContain('password');
});

it('n\'expose le détail opérationnel que sous accès support temporaire, journalisé et notifié', function (): void {
    Notification::fake();
    $t = tenant();
    $admin = platformAdmin();

    asPlatformAdmin($admin)->get("/super-admin/entreprises/{$t['organization']->ulid}?onglet=etablissements")->assertOk()
        ->assertInertia(fn ($p) => $p->where('supportAccess', null)->where('establishments.0.hours', null));

    asPlatformAdmin($admin)->post("/super-admin/entreprises/{$t['organization']->ulid}/acces-support", ['reason' => 'Ticket : horaires incorrects', 'minutes' => 30])
        ->assertSessionHasNoErrors();
    Notification::assertSentTo($t['owner'], OrganizationStatusNotification::class, fn ($n) => $n->kind === 'support_access');

    asPlatformAdmin($admin)->get("/super-admin/entreprises/{$t['organization']->ulid}?onglet=etablissements")->assertOk()
        ->assertInertia(fn ($p) => $p->whereNot('supportAccess', null)->where('establishments.0.hours', []));
    expect(AuditLog::query()->where('action', 'support.access_viewed')->count())->toBe(1);

    // Expiration automatique.
    $this->travel(31)->minutes();
    expect(SupportAccessGrant::query()->valid()->count())->toBe(0);
    asPlatformAdmin($admin)->get("/super-admin/entreprises/{$t['organization']->ulid}?onglet=etablissements")
        ->assertInertia(fn ($p) => $p->where('supportAccess', null));
});

it('refuse une durée d\'accès support hors des limites', function (): void {
    $t = tenant();
    asPlatformAdmin()->post("/super-admin/entreprises/{$t['organization']->ulid}/acces-support", ['reason' => 'Motif suffisant', 'minutes' => 600])
        ->assertSessionHasErrors('minutes');
});
