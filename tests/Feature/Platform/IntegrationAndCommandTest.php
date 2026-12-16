<?php

declare(strict_types=1);

use App\Domain\Billing\Enums\BillingCycle;
use App\Domain\Billing\Models\Plan;
use App\Domain\Billing\SubscriptionManager;
use App\Domain\Integrations\Models\OrganizationIntegration;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('n\'active un connecteur que s\'il est inclus dans l\'offre et chiffre ses identifiants', function (): void {
    $t = tenant();
    $org = $t['organization'];
    app(SubscriptionManager::class)->assign($org, Plan::query()->where('code', 'decouverte')->firstOrFail(), BillingCycle::Free, 0);

    asPlatformAdmin()->post("/super-admin/entreprises/{$org->ulid}/integrations/kori_caisse", ['config' => ['account_id' => 'K-1', 'api_key' => 'cle-secrete-kori']])
        ->assertSessionHasErrors('connector');

    $sub = app(SubscriptionManager::class)->current($org);
    app(SubscriptionManager::class)->changePlan($sub, Plan::query()->where('code', 'professionnel')->firstOrFail(), BillingCycle::Free);
    asPlatformAdmin()->post("/super-admin/entreprises/{$org->ulid}/integrations/kori_caisse", ['config' => ['account_id' => 'K-1', 'api_key' => 'cle-secrete-kori']])
        ->assertSessionHasNoErrors();

    $integration = OrganizationIntegration::query()->firstOrFail();
    expect($integration->status)->toBe('pending')
        ->and(DB::table('organization_integrations')->value('config'))->not->toContain('cle-secrete-kori');

    $page = asPlatformAdmin()->get("/super-admin/entreprises/{$org->ulid}?onglet=integrations")->viewData('page');
    expect(json_encode($page))->not->toContain('cle-secrete-kori');

    asPlatformAdmin()->delete("/super-admin/integrations/{$integration->ulid}")->assertSessionHasNoErrors();
    expect($integration->fresh()?->status)->toBe('revoked')->and($integration->fresh()?->config)->toBe([]);

    asPlatformAdmin()->post("/super-admin/entreprises/{$org->ulid}/integrations/orange_money", ['config' => []])->assertSessionHasErrors('connector');
});

it('crée le premier administrateur de plateforme de façon interactive', function (): void {
    $this->artisan('naba:platform-admin')
        ->expectsQuestion('Adresse e-mail', 'admin@nabaresto.test')
        ->expectsQuestion('Prénom', 'Warren')
        ->expectsQuestion('Nom', 'Admin')
        ->expectsQuestion('Mot de passe (12 caractères minimum)', 'Tres-Robuste-2026')
        ->expectsQuestion('Confirmation du mot de passe', 'Tres-Robuste-2026')
        ->assertSuccessful();

    $admin = User::query()->where('email', 'admin@nabaresto.test')->firstOrFail();
    expect($admin->is_platform_admin)->toBeTrue()->and($admin->hasTwoFactorEnabled())->toBeFalse();

    $this->artisan('naba:platform-admin', ['--email' => 'faible@nabaresto.test'])
        ->expectsQuestion('Prénom', 'A')->expectsQuestion('Nom', 'B')
        ->expectsQuestion('Mot de passe (12 caractères minimum)', 'court')
        ->expectsQuestion('Confirmation du mot de passe', 'court')
        ->assertFailed();
    expect(User::query()->where('email', 'faible@nabaresto.test')->exists())->toBeFalse();
});
