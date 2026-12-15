<?php

declare(strict_types=1);

use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Tenancy\Models\Establishment;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->t = tenant('Groupe Saveurs', ['Saveurs Ouaga 2000']);
});

function establishmentPayload(array $overrides = []): array
{
    return [...[
        'name' => 'Saveurs Koulouba', 'type' => 'maquis', 'address' => 'Koulouba', 'city' => 'Ouagadougou', 'country_code' => 'BF',
        'currency' => 'XOF', 'timezone' => 'Africa/Ouagadougou', 'locale' => 'fr', 'phone' => '+226 70 11 22 33',
        'offers_dine_in' => true, 'offers_takeaway' => true, 'offers_delivery' => true,
        'uses_table_management' => false, 'uses_inventory' => true, 'price_display' => 'ht',
    ], ...$overrides];
}

it('crée, consulte et modifie un établissement', function (): void {
    $this->actingAs($this->t['owner'])->post('/app/etablissements', establishmentPayload())->assertSessionHasNoErrors();
    $est = Establishment::query()->where('name', 'Saveurs Koulouba')->sole();
    expect($est->organization_id)->toBe($this->t['organization']->id)
        ->and($est->phone)->toBe('+22670112233')
        ->and($est->price_display)->toBe('ht');

    $this->get("/app/etablissements/{$est->ulid}")->assertInertia(fn (Assert $p) => $p->where('establishment.name', 'Saveurs Koulouba'));
    $this->put("/app/etablissements/{$est->ulid}", establishmentPayload(['name' => 'Saveurs Koulouba II']))->assertSessionHasNoErrors();
    expect($est->fresh()?->name)->toBe('Saveurs Koulouba II');
});

it('ignore toute tentative de rattacher l’établissement à une autre organisation', function (): void {
    $other = tenant('Le Baobab', []);
    $this->actingAs($this->t['owner'])->post('/app/etablissements', establishmentPayload(['organization_id' => $other['organization']->id]));
    expect(Establishment::query()->where('name', 'Saveurs Koulouba')->value('organization_id'))->toBe($this->t['organization']->id);
});

it('refuse un nom en double dans l’organisation (insensible à la casse)', function (): void {
    $this->actingAs($this->t['owner'])->post('/app/etablissements', establishmentPayload(['name' => 'SAVEURS OUAGA 2000']))
        ->assertSessionHasErrors(['name' => 'Un établissement porte déjà ce nom dans votre organisation.']);
});

it('recherche et filtre les établissements', function (): void {
    Establishment::factory()->for($this->t['organization'])->create(['name' => 'Saveurs Bobo', 'city' => 'Bobo-Dioulasso', 'type' => 'grill']);
    Establishment::factory()->for($this->t['organization'])->inactive()->create(['name' => 'Ancien site']);

    $this->actingAs($this->t['owner']);
    $this->get('/app/etablissements?q=bobo')->assertInertia(fn (Assert $p) => $p->has('establishments', 1)->where('establishments.0.name', 'Saveurs Bobo'));
    $this->get('/app/etablissements?status=inactive')->assertInertia(fn (Assert $p) => $p->has('establishments', 1)->where('establishments.0.name', 'Ancien site'));
    $this->get('/app/etablissements?type=grill')->assertInertia(fn (Assert $p) => $p->has('establishments', 1));
    $this->get('/app/etablissements?q=%25')->assertInertia(fn (Assert $p) => $p->has('establishments', 0)); // joker échappé
});

it('active et désactive, sans jamais désactiver le dernier établissement actif', function (): void {
    [$only] = $this->t['establishments'];
    $this->actingAs($this->t['owner'])->post("/app/etablissements/{$only->ulid}/statut")->assertSessionHasErrors('establishment');

    $second = Establishment::factory()->for($this->t['organization'])->create(['name' => 'Second']);
    $this->post("/app/etablissements/{$second->ulid}/statut")->assertSessionHasNoErrors();
    expect($second->fresh()?->is_active)->toBeFalse();
    // Un établissement désactivé n'est plus sélectionnable.
    $this->post('/app/contexte/etablissement', ['establishment' => $second->ulid])->assertNotFound();
    $this->post("/app/etablissements/{$second->ulid}/statut");
    expect($second->fresh()?->is_active)->toBeTrue();
});

it('enregistre les horaires d’ouverture et les jours de fermeture', function (): void {
    [$est] = $this->t['establishments'];
    $this->actingAs($this->t['owner'])->put("/app/etablissements/{$est->ulid}/horaires", ['hours' => [
        ['weekday' => 1, 'opens_at' => '08:00', 'closes_at' => '14:00'],
        ['weekday' => 1, 'opens_at' => '18:00', 'closes_at' => '01:00'], // après minuit
    ]])->assertSessionHasNoErrors();
    expect($est->openingHours()->count())->toBe(2);

    $this->put("/app/etablissements/{$est->ulid}/horaires", ['hours' => [['weekday' => 8, 'opens_at' => '25:00', 'closes_at' => '08:00']]])
        ->assertSessionHasErrors(['hours.0.weekday', 'hours.0.opens_at']);
    expect($est->openingHours()->count())->toBe(2);

    $date = now()->addWeek()->toDateString();
    $this->post("/app/etablissements/{$est->ulid}/fermetures", ['date' => $date, 'reason' => 'Tabaski'])->assertSessionHasNoErrors();
    $this->post("/app/etablissements/{$est->ulid}/fermetures", ['date' => $date])->assertSessionHasErrors(['date' => 'Ce jour de fermeture est déjà enregistré.']);
    $this->post("/app/etablissements/{$est->ulid}/fermetures", ['date' => now()->subDay()->toDateString()])->assertSessionHasErrors('date');
    $closure = $est->closureDays()->sole();
    $this->delete("/app/etablissements/{$est->ulid}/fermetures/{$closure->id}")->assertSessionHasNoErrors();
    expect($est->closureDays()->count())->toBe(0);
});

it('affecte et retire un collaborateur d’un établissement', function (): void {
    [$ouaga] = $this->t['establishments'];
    $koulouba = Establishment::factory()->for($this->t['organization'])->create(['name' => 'Koulouba']);
    $cashier = member($this->t['organization'], role: RoleKey::Cashier, establishments: [$koulouba]);

    $this->actingAs($this->t['owner'])->post("/app/etablissements/{$ouaga->ulid}/affectations", ['membership' => $cashier->ulid])->assertSessionHasNoErrors();
    expect($cashier->establishments()->count())->toBe(2);

    $this->delete("/app/etablissements/{$ouaga->ulid}/affectations/{$cashier->ulid}")->assertSessionHasNoErrors();
    expect($cashier->establishments()->pluck('establishments.id')->all())->toBe([$koulouba->id]);
});

it('conserve l’établissement actif entre les navigations', function (): void {
    $second = Establishment::factory()->for($this->t['organization'])->create(['name' => 'Zzz Second']);
    $this->actingAs($this->t['owner'])->post('/app/contexte/etablissement', ['establishment' => $second->ulid]);
    $this->get('/app/etablissements')->assertInertia(fn (Assert $p) => $p->where('tenant.establishment.name', 'Zzz Second'));
    expect($this->t['owner']->fresh()?->current_establishment_id)->toBe($second->id);

    // Nouvelle session : la sélection est restaurée depuis le compte.
    $this->flushSession();
    $this->actingAs($this->t['owner']->fresh())->get('/app')->assertInertia(fn (Assert $p) => $p->where('tenant.establishment.name', 'Zzz Second'));
});
