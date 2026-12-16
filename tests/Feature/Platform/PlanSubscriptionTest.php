<?php

declare(strict_types=1);

use App\Domain\Billing\Enums\BillingCycle;
use App\Domain\Billing\Enums\SubscriptionStatus;
use App\Domain\Billing\Models\Plan;
use App\Domain\Billing\Models\Subscription;
use App\Domain\Billing\Notifications\SubscriptionStatusNotification;
use App\Domain\Billing\SubscriptionManager;
use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Identity\Models\Role;
use App\Domain\Tenancy\Actions\CreateOrganization;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

function planPayload(Plan $plan, array $overrides = []): array
{
    return [
        'code' => $plan->code, 'name' => $plan->name, 'description' => $plan->description, 'currency' => $plan->currency,
        'price_monthly' => '', 'price_yearly' => '', 'trial_days' => $plan->trial_days, 'features' => $plan->features,
        'is_active' => true, 'is_public' => true, 'sort_order' => $plan->sort_order,
        'max_establishments' => $plan->max_establishments, 'max_establishments_unlimited' => $plan->max_establishments === null,
        'max_users' => $plan->max_users, 'max_users_unlimited' => $plan->max_users === null,
        'max_registers' => $plan->max_registers, 'max_registers_unlimited' => $plan->max_registers === null,
        'max_products' => $plan->max_products, 'max_products_unlimited' => $plan->max_products === null,
        'storage_mb' => $plan->storage_mb, 'storage_mb_unlimited' => $plan->storage_mb === null,
        ...$overrides,
    ];
}

it('livre quatre offres de démonstration sans tarif fixé', function (): void {
    expect(Plan::query()->orderBy('sort_order')->pluck('code')->all())->toBe(['decouverte', 'essentiel', 'professionnel', 'entreprise'])
        ->and(Plan::query()->whereNotNull('price_monthly_minor')->orWhereNotNull('price_yearly_minor')->count())->toBe(0)
        ->and(Plan::query()->where('code', 'entreprise')->value('max_establishments'))->toBeNull();
});

it('versionne une offre sans modifier les contrats existants', function (): void {
    $t = tenant();
    $plan = Plan::query()->where('code', 'essentiel')->firstOrFail();
    $sub = app(SubscriptionManager::class)->assign($t['organization'], $plan, BillingCycle::Free, 0);

    asPlatformAdmin()->put("/super-admin/offres/{$plan->ulid}", planPayload($plan, ['max_users' => 3, 'price_monthly' => '15 000']))
        ->assertSessionHasNoErrors();
    $plan->refresh();
    expect($plan->version)->toBe(2)->and($plan->max_users)->toBe(3)->and($plan->price_monthly_minor)->toBe(15000);

    $sub->refresh();
    expect($sub->plan_version)->toBe(1)->and($sub->limit('max_users'))->toBe(10);

    asPlatformAdmin()->post("/super-admin/abonnements/{$sub->ulid}/appliquer-version")->assertSessionHasNoErrors();
    expect($sub->fresh()?->limit('max_users'))->toBe(3)->and($sub->fresh()?->plan_version)->toBe(2);
});

it('exige une limite explicite ou la mention illimité et refuse les montants invalides', function (): void {
    $plan = Plan::query()->where('code', 'essentiel')->firstOrFail();
    asPlatformAdmin()->put("/super-admin/offres/{$plan->ulid}", planPayload($plan, ['max_users' => null, 'max_users_unlimited' => false]))
        ->assertSessionHasErrors('max_users');
    asPlatformAdmin()->put("/super-admin/offres/{$plan->ulid}", planPayload($plan, ['price_monthly' => '12,5']))
        ->assertSessionHasErrors('price_monthly');
    asPlatformAdmin()->put("/super-admin/offres/{$plan->ulid}", planPayload($plan, ['max_users' => null, 'max_users_unlimited' => true]))
        ->assertSessionHasNoErrors();
    expect($plan->fresh()?->max_users)->toBeNull();
});

it('gère le cycle de vie complet d\'un abonnement avec historique', function (): void {
    Notification::fake();
    $t = tenant();
    $plan = Plan::query()->where('code', 'professionnel')->firstOrFail();

    asPlatformAdmin()->post("/super-admin/entreprises/{$t['organization']->ulid}/abonnement", ['plan' => $plan->ulid, 'billing_cycle' => 'monthly'])
        ->assertSessionHasErrors('billing_cycle'); // tarif mensuel non défini

    asPlatformAdmin()->post("/super-admin/entreprises/{$t['organization']->ulid}/abonnement", ['plan' => $plan->ulid, 'billing_cycle' => 'free', 'trial_days' => 14])
        ->assertSessionHasNoErrors();
    $sub = Subscription::query()->where('organization_id', $t['organization']->id)->firstOrFail();
    expect($sub->status)->toBe(SubscriptionStatus::Trialing);

    // Fin d'essai → impayé → expiré après la durée de grâce.
    $this->travel(15)->days();
    app(SubscriptionManager::class)->sweep();
    expect($sub->fresh()?->status)->toBe(SubscriptionStatus::PastDue);
    $this->travel(8)->days();
    app(SubscriptionManager::class)->sweep();
    expect($sub->fresh()?->status)->toBe(SubscriptionStatus::Expired);

    // Renouvellement manuel → actif, converti.
    asPlatformAdmin()->post("/super-admin/abonnements/{$sub->ulid}/renouveler")->assertSessionHasNoErrors();
    expect($sub->fresh()?->status)->toBe(SubscriptionStatus::Active)->and($sub->fresh()?->converted_at)->not->toBeNull();
    Notification::assertSentTo($t['owner'], SubscriptionStatusNotification::class);

    asPlatformAdmin()->post("/super-admin/abonnements/{$sub->ulid}/suspendre", ['reason' => 'Contrôle'])->assertSessionHasNoErrors();
    expect($sub->fresh()?->status)->toBe(SubscriptionStatus::Suspended);
    asPlatformAdmin()->post("/super-admin/abonnements/{$sub->ulid}/reactiver")->assertSessionHasNoErrors();
    expect($sub->fresh()?->status)->toBe(SubscriptionStatus::Active);
    asPlatformAdmin()->post("/super-admin/abonnements/{$sub->ulid}/resilier", ['reason' => 'Fermeture du restaurant'])->assertSessionHasNoErrors();
    expect($sub->fresh()?->status)->toBe(SubscriptionStatus::Canceled);
    asPlatformAdmin()->post("/super-admin/abonnements/{$sub->ulid}/suspendre", ['reason' => 'Contrôle'])->assertSessionHasErrors('subscription');

    expect($sub->events()->pluck('type')->all())->toBe(['canceled', 'reactivated', 'suspended', 'renewed', 'expired', 'trial_ended', 'assigned']);
});

it('envoie un rappel unique avant la fin de l\'essai', function (): void {
    Notification::fake();
    $t = tenant();
    app(SubscriptionManager::class)->assign($t['organization'], Plan::query()->where('code', 'essentiel')->firstOrFail(), BillingCycle::Free, 5);
    $this->travel(3)->days();
    app(SubscriptionManager::class)->sweep();
    app(SubscriptionManager::class)->sweep();
    Notification::assertSentToTimes($t['owner'], SubscriptionStatusNotification::class, 1);
});

it('fait respecter les quotas côté serveur sans supprimer de données lors d\'une réduction', function (): void {
    $t = tenant('Groupe Quota', ['A', 'B']);
    $decouverte = Plan::query()->where('code', 'decouverte')->firstOrFail(); // 1 établissement, 3 utilisateurs
    app(SubscriptionManager::class)->assign($t['organization'], $decouverte, BillingCycle::Free, 0);

    // Déjà au-delà : rien n'est supprimé, la création est bloquée.
    $this->actingAs($t['owner'])->post('/app/etablissements', [
        'name' => 'C', 'type' => 'restaurant', 'address' => 'Rue 1', 'city' => 'Ouagadougou', 'country_code' => 'BF',
        'currency' => 'XOF', 'timezone' => 'Africa/Ouagadougou', 'locale' => 'fr', 'offers_dine_in' => true, 'price_display' => 'ttc',
    ])->assertSessionHasErrors('name');
    expect($t['organization']->establishments()->count())->toBe(2);

    $this->actingAs($t['owner'])->get('/app')->assertInertia(fn ($p) => $p->where('plan.quotas.0.over', true));

    // Utilisateurs : 1 propriétaire, limite 3 → deux invitations possibles, la troisième refusée.
    $role = Role::byKey(RoleKey::Waiter);
    foreach (['a@exemple.test', 'b@exemple.test'] as $email) {
        $this->actingAs($t['owner'])->post('/app/collaborateurs/invitations', ['email' => $email, 'role' => $role->key, 'establishments' => [$t['establishments'][0]->ulid]])
            ->assertSessionHasNoErrors();
    }
    $this->actingAs($t['owner'])->post('/app/collaborateurs/invitations', ['email' => 'c@exemple.test', 'role' => $role->key, 'establishments' => [$t['establishments'][0]->ulid]])
        ->assertSessionHasErrors('email');
});

it('ouvre automatiquement un essai sur l\'offre par défaut à la création d\'une organisation', function (): void {
    $owner = User::factory()->create();
    [$organization] = app(CreateOrganization::class)->handle($owner,
        ['name' => 'Chez Awa', 'country_code' => 'BF', 'city' => 'Ouagadougou', 'address' => 'Rue 3', 'phone' => '+22670000000', 'email' => 'awa@exemple.test'],
        ['name' => 'Chez Awa Centre', 'type' => 'maquis', 'address' => 'Rue 3', 'city' => 'Ouagadougou', 'country_code' => 'BF', 'currency' => 'XOF', 'timezone' => 'Africa/Ouagadougou', 'locale' => 'fr'],
        ['offers_dine_in' => true, 'price_display' => 'ttc'],
    );
    $sub = app(SubscriptionManager::class)->current($organization);
    expect($sub?->status)->toBe(SubscriptionStatus::Trialing)->and($sub?->terms['plan_code'])->toBe('professionnel');
});
