<?php

declare(strict_types=1);

use App\Domain\Identity\Enums\RoleKey;
use App\Models\User;
use App\Support\Security\Totp;
use Inertia\Testing\AssertableInertia as Assert;

it('refuse le super admin aux invités, propriétaires et collaborateurs', function (): void {
    $this->get('/super-admin')->assertRedirect('/connexion');

    $t = tenant();
    $this->actingAs($t['owner'])->get('/super-admin')->assertForbidden();
    $this->actingAs($t['owner'])->post("/super-admin/entreprises/{$t['organization']->ulid}/suspendre", ['reason' => 'tentative'])->assertForbidden();

    $cashier = member($t['organization'], null, RoleKey::Cashier, [$t['establishments'][0]])->user;
    $this->actingAs($cashier)->get('/super-admin/entreprises')->assertForbidden();
    $this->actingAs($cashier)->get('/super-admin/recherche?q=test')->assertForbidden();
    expect($t['organization']->fresh()?->suspended_at)->toBeNull();
});

it('impose l\'activation de la double authentification à un administrateur', function (): void {
    $admin = User::factory()->create();
    $admin->forceFill(['is_platform_admin' => true])->save();

    $this->actingAs($admin)->get('/super-admin')->assertRedirect(route('super-admin.2fa.setup'));
    $this->actingAs($admin)->get('/super-admin/securite/2fa')->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('super-admin/auth/TwoFactorSetup')->has('uri')->has('secret'));

    $secret = (string) $admin->fresh()?->two_factor_secret;
    expect($secret)->not->toBe('');
    // Secret chiffré en base.
    expect(DB::table('users')->where('id', $admin->id)->value('two_factor_secret'))->not->toContain($secret);

    $this->actingAs($admin)->post('/super-admin/securite/2fa', ['code' => '000000'])->assertSessionHasErrors('code');
    $this->actingAs($admin)->post('/super-admin/securite/2fa', ['code' => Totp::code($secret, time())])
        ->assertRedirect(route('super-admin.2fa.recovery'));
    expect($admin->fresh()?->hasTwoFactorEnabled())->toBeTrue();
    $this->get('/super-admin')->assertOk();
});

it('demande le code à chaque nouvelle session et accepte un code de secours une seule fois', function (): void {
    $admin = platformAdmin();

    $this->actingAs($admin)->get('/super-admin/entreprises')->assertRedirect(route('super-admin.2fa.challenge'));
    $this->actingAs($admin)->post('/super-admin/2fa', ['code' => '123456'])->assertSessionHasErrors('code');
    $this->actingAs($admin)->post('/super-admin/2fa', ['code' => 'aaaaa-bbbbb'])->assertRedirect(url('/super-admin/entreprises'));
    expect($admin->fresh()?->two_factor_recovery_codes)->toBe([]);

    // Nouvelle session : le code de secours consommé est refusé, le TOTP accepté.
    $this->flushSession();
    $this->actingAs($admin)->post('/super-admin/2fa', ['code' => 'AAAAA-BBBBB'])->assertSessionHasErrors('code');
    $this->actingAs($admin)->post('/super-admin/2fa', ['code' => Totp::code((string) $admin->two_factor_secret, time())])
        ->assertRedirect(route('super-admin.dashboard'));
});

it('affiche le tableau de bord plateforme avec des indicateurs réels et l\'état technique', function (): void {
    tenant('Groupe Alpha', ['A1', 'A2', 'A3']);
    tenant('Groupe Beta', ['B1']);

    asPlatformAdmin()->get('/super-admin?periode=7')->assertOk()
        ->assertInertia(fn (Assert $p) => $p->component('super-admin/Dashboard')
            ->where('metrics.period_days', 7)
            ->where('metrics.counts.organizations', 2)
            ->where('metrics.counts.establishments', 4)
            ->where('metrics.revenue', [])
            ->where('metrics.conversion', null)
            ->has('metrics.series', 8)
            ->where('system.report.healthy', true)
            ->where('system.report.checks.0.key', 'database')
            ->where('system.report.checks.1.key', 'redis')
            ->has('system.queue.failed'));
});

it('recherche des organisations et des utilisateurs', function (): void {
    tenant('Maquis du Soleil');

    asPlatformAdmin()->getJson('/super-admin/recherche?q=soleil')->assertOk()
        ->assertJsonPath('organizations.0.title', 'Maquis du Soleil')
        ->assertJsonCount(0, 'users');
});

it('propose le choix d\'espace à un administrateur qui est aussi restaurateur', function (): void {
    $t = tenant();
    $t['owner']->forceFill(['is_platform_admin' => true, 'password' => 'motdepasse1'])->save();

    $this->post('/connexion', ['email' => $t['owner']->email, 'password' => 'motdepasse1'])->assertRedirect(route('spaces.index'));
    $this->get('/espaces')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Spaces')
        ->has('spaces', 2)->where('spaces.0.key', 'platform')->where('spaces.1.key', 'app'));
});

it('n\'oriente jamais un caissier vers une caisse inexistante', function (): void {
    $t = tenant();
    $cashier = member($t['organization'], null, RoleKey::Cashier, [$t['establishments'][0]])->user;
    $cashier->forceFill(['password' => 'motdepasse1'])->save();

    $this->post('/connexion', ['email' => $cashier->email, 'password' => 'motdepasse1'])->assertRedirect(route('app.dashboard'));
});
