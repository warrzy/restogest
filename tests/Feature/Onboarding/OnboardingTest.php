<?php

declare(strict_types=1);

use App\Domain\Identity\Models\Membership;
use App\Domain\Onboarding\Models\OnboardingDraft;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

function onboardingSteps(TestCase $test, User $user): void
{
    $test->actingAs($user)->post('/onboarding/etape/2', [
        'name' => 'Groupe Saveurs', 'legal_name' => 'Saveurs SARL', 'country_code' => 'BF', 'city' => 'Ouagadougou',
        'address' => 'Avenue Kwame Nkrumah', 'phone' => '+226 25 30 00 00', 'email' => 'contact@saveurs.bf',
        'logo' => UploadedFile::fake()->image('logo.png'),
    ])->assertRedirect('/onboarding?etape=3');
    $test->post('/onboarding/etape/3', [
        'name' => 'Saveurs Ouaga 2000', 'type' => 'restaurant', 'address' => 'Ouaga 2000', 'city' => 'Ouagadougou',
        'country_code' => 'BF', 'currency' => 'XOF', 'timezone' => 'Africa/Ouagadougou', 'locale' => 'fr',
    ])->assertRedirect('/onboarding?etape=4');
    $test->post('/onboarding/etape/4', [
        'offers_dine_in' => true, 'offers_takeaway' => true, 'offers_delivery' => false,
        'uses_table_management' => true, 'uses_inventory' => false, 'price_display' => 'ttc',
    ])->assertRedirect('/onboarding?etape=5');
}

it('crée l’organisation, l’établissement et le propriétaire en fin de parcours', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();

    onboardingSteps($this, $user);
    $this->get('/onboarding')->assertInertia(fn (Assert $p) => $p->component('onboarding/Wizard')->where('step', 5));

    $this->post('/onboarding/terminer')->assertRedirect(route('app.dashboard'));

    $organization = Organization::query()->sole();
    $establishment = Establishment::query()->sole();
    $membership = Membership::query()->sole();
    expect($organization->name)->toBe('Groupe Saveurs')
        ->and($organization->default_currency)->toBe('XOF')
        ->and($organization->logo_path)->toStartWith("organizations/{$organization->ulid}/")
        ->and($establishment->organization_id)->toBe($organization->id)
        ->and($establishment->offers_takeaway)->toBeTrue()
        ->and($membership->role->key)->toBe('owner')
        ->and($membership->all_establishments)->toBeTrue()
        ->and($user->fresh()?->current_establishment_id)->toBe($establishment->id);
    Storage::disk('local')->assertExists((string) $organization->logo_path);

    $this->get('/app')->assertOk()->assertInertia(fn (Assert $p) => $p
        ->where('tenant.organization.name', 'Groupe Saveurs')
        ->where('tenant.establishment.name', 'Saveurs Ouaga 2000'));
});

it('reprend un onboarding interrompu à l’étape atteinte', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    $this->actingAs($user)->post('/onboarding/etape/2', [
        'name' => 'Le Baobab', 'country_code' => 'BF', 'city' => 'Ouagadougou', 'address' => 'Zogona',
        'phone' => '+22625000000', 'email' => 'baobab@example.com',
    ]);

    // Nouvelle session (déconnexion puis reconnexion).
    $this->post('/deconnexion');
    $this->actingAs($user)->get('/app')->assertRedirect(route('onboarding.show'));
    $this->get('/onboarding')->assertInertia(fn (Assert $p) => $p
        ->where('step', 3)
        ->where('data.organization.name', 'Le Baobab')
        ->where('data.establishment.city', 'Ouagadougou'));

    // Impossible de sauter à l'étape 5 sans avoir validé les précédentes.
    $this->get('/onboarding?etape=5')->assertInertia(fn (Assert $p) => $p->where('step', 3));
    $this->post('/onboarding/etape/4', ['price_display' => 'ttc'])->assertNotFound();
});

it('ne crée jamais de doublon en cas de double soumission', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    onboardingSteps($this, $user);

    $this->post('/onboarding/terminer')->assertRedirect(route('app.dashboard'));
    $this->post('/onboarding/terminer')->assertRedirect(route('app.dashboard'));

    expect(Organization::query()->count())->toBe(1)
        ->and(Establishment::query()->count())->toBe(1)
        ->and(Membership::query()->count())->toBe(1)
        ->and(OnboardingDraft::query()->whereNotNull('completed_at')->count())->toBe(1);
});

it('annule toute la création si une étape échoue (transaction)', function (): void {
    Storage::fake('local');
    $user = User::factory()->create();
    onboardingSteps($this, $user);
    // Données corrompues : la validation finale échoue.
    $draft = OnboardingDraft::query()->sole();
    $draft->forceFill(['data' => [...$draft->data, 'establishment' => ['name' => '']]])->save();

    $this->post('/onboarding/terminer')->assertSessionHasErrors();

    expect(Organization::query()->count())->toBe(0)
        ->and(Membership::query()->count())->toBe(0)
        ->and($draft->fresh()?->completed_at)->toBeNull();
});

it('permet à un membre existant de créer une organisation supplémentaire', function (): void {
    Storage::fake('local');
    $t = tenant('Première');
    $owner = $t['owner'];

    $this->actingAs($owner)->get('/onboarding')->assertRedirect(route('app.dashboard'));
    $this->get('/onboarding?nouvelle=1')->assertInertia(fn (Assert $p) => $p->where('mode', 'additional')->where('step', 2));
    onboardingSteps($this, $owner);
    $this->post('/onboarding/terminer')->assertRedirect(route('app.dashboard'));

    $this->get('/app')->assertInertia(fn (Assert $p) => $p
        ->where('tenant.organization.name', 'Groupe Saveurs')
        ->has('tenant.organizations', 2));
});
