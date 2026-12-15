<?php

declare(strict_types=1);

use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Notifications\InvitationNotification;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/*
| Isolation multi-tenant — critère bloquant de la phase 1.
| Organisation A (Groupe Saveurs) et B (Le Baobab), jeux de données distincts.
*/

beforeEach(function (): void {
    $this->a = tenant('Groupe Saveurs', ['Saveurs Ouaga 2000', 'Saveurs Koulouba', 'Saveurs Bobo-Dioulasso']);
    $this->b = tenant('Le Baobab', ['Le Baobab Centre', 'Le Baobab Zogona']);
});

it('un utilisateur de A ne peut consulter aucun établissement de B', function (): void {
    $foreign = $this->b['establishments'][0];

    $this->actingAs($this->a['owner'])->get("/app/etablissements/{$foreign->ulid}")->assertNotFound();
    $this->get("/app/etablissements/{$foreign->ulid}/modifier")->assertNotFound();
    $this->get('/app/etablissements')->assertInertia(fn (Assert $p) => $p
        ->has('establishments', 3)
        ->where('establishments', fn ($list) => collect($list)->pluck('name')->every(fn ($n) => str_starts_with($n, 'Saveurs'))));
});

it('un utilisateur de A ne peut modifier aucune donnée de B', function (): void {
    $foreign = $this->b['establishments'][0];
    $foreignMember = member($this->b['organization'], role: RoleKey::Cashier, establishments: [$foreign]);
    $foreignInvitation = Invitation::query()->create([
        'organization_id' => $this->b['organization']->id, 'email' => 'x@example.com', 'role_id' => $foreignMember->role_id,
        'token_hash' => Invitation::hashToken('t'), 'expires_at' => now()->addDay(),
    ]);

    $this->actingAs($this->a['owner']);
    $this->put("/app/etablissements/{$foreign->ulid}", ['name' => 'Piraté'])->assertNotFound();
    $this->post("/app/etablissements/{$foreign->ulid}/statut")->assertNotFound();
    $this->put("/app/etablissements/{$foreign->ulid}/horaires", ['hours' => []])->assertNotFound();
    $this->post("/app/etablissements/{$foreign->ulid}/fermetures", ['date' => now()->addDay()->toDateString()])->assertNotFound();
    $this->put("/app/collaborateurs/{$foreignMember->ulid}", ['role' => 'waiter'])->assertNotFound();
    $this->post("/app/collaborateurs/{$foreignMember->ulid}/desactiver")->assertNotFound();
    $this->post("/app/collaborateurs/invitations/{$foreignInvitation->ulid}/annuler")->assertNotFound();

    expect($foreign->fresh()?->name)->toBe('Le Baobab Centre')
        ->and($foreign->fresh()?->is_active)->toBeTrue()
        ->and($foreignMember->fresh()?->deactivated_at)->toBeNull()
        ->and($foreignInvitation->fresh()?->revoked_at)->toBeNull();
});

it('un utilisateur de A ne peut pas accéder aux fichiers de B', function (): void {
    Storage::fake('local');
    $this->actingAs($this->b['owner'])->post('/app/organisation/logo', ['logo' => UploadedFile::fake()->image('b.png')])->assertSessionHasNoErrors();
    $this->actingAs($this->b['owner'])->post('/app/profil/avatar', ['avatar' => UploadedFile::fake()->image('b.png')]);

    $orgB = $this->b['organization']->ulid;
    $this->actingAs($this->b['owner'])->get("/medias/organisations/{$orgB}/logo")->assertOk();
    $this->actingAs($this->a['owner'])->get("/medias/organisations/{$orgB}/logo")->assertNotFound();
    $this->actingAs($this->a['owner'])->get("/medias/avatars/{$this->b['owner']->ulid}")->assertNotFound();
    // Fichiers hors du dossier public.
    expect(Storage::disk('local')->path((string) $this->b['organization']->fresh()?->logo_path))->not->toContain('/public/');
});

it('changer un identifiant dans l’URL ne donne aucun accès supplémentaire', function (): void {
    [$ouaga, $koulouba] = $this->a['establishments'];
    $manager = member($this->a['organization'], role: RoleKey::EstablishmentManager, establishments: [$ouaga]);

    $this->actingAs($manager->user)->get("/app/etablissements/{$ouaga->ulid}")->assertOk();
    $this->get("/app/etablissements/{$koulouba->ulid}")->assertNotFound();
    $this->get('/app/etablissements/'.$ouaga->id)->assertNotFound(); // clé interne
    $this->get('/app/etablissements/'.strtoupper($koulouba->ulid))->assertNotFound();
    $this->post('/app/contexte/etablissement', ['establishment' => $koulouba->ulid])->assertNotFound();
    $this->post('/app/contexte/organisation', ['organization' => $this->b['organization']->ulid])->assertNotFound();
});

it('un responsable ne peut pas administrer un établissement non autorisé', function (): void {
    [$ouaga, $koulouba] = $this->a['establishments'];
    $manager = member($this->a['organization'], role: RoleKey::EstablishmentManager, establishments: [$ouaga]);

    $this->actingAs($manager->user);
    $this->put("/app/etablissements/{$koulouba->ulid}", ['name' => 'X'])->assertNotFound();
    $this->post('/app/etablissements', ['name' => 'Nouveau'])->assertForbidden(); // pas establishment.create
    $this->post("/app/etablissements/{$ouaga->ulid}/statut")->assertRedirect(); // autorisé sur le sien
    expect($ouaga->fresh()?->is_active)->toBeFalse();

    // Invitation sur un établissement non attribué refusée.
    $this->post('/app/collaborateurs/invitations', ['email' => 'c@example.com', 'role' => 'cashier', 'establishments' => [$koulouba->ulid]])
        ->assertSessionHasErrors('establishments');
    // Ne voit que les établissements attribués.
    $this->get('/app/etablissements')->assertInertia(fn (Assert $p) => $p->has('establishments', 1));
});

it('un employé désactivé perd effectivement ses accès', function (): void {
    $cashier = member($this->a['organization'], role: RoleKey::Cashier, establishments: [$this->a['establishments'][0]]);

    $this->actingAs($cashier->user)->get('/app')->assertOk();
    $this->actingAs($this->a['owner'])->post("/app/collaborateurs/{$cashier->ulid}/desactiver")->assertSessionHasNoErrors();

    // Plus aucune organisation active : renvoyé vers l'onboarding, aucune donnée de A.
    $this->actingAs($cashier->user)->get('/app')->assertRedirect(route('onboarding.show'));
    $this->get("/app/etablissements/{$this->a['establishments'][0]->ulid}")->assertRedirect(route('onboarding.show'));
});

it('un changement d’organisation actualise les permissions', function (): void {
    $shared = User::factory()->create();
    member($this->a['organization'], $shared, RoleKey::OrganizationAdmin);
    member($this->b['organization'], $shared, RoleKey::Waiter, [$this->b['establishments'][0]]);

    $this->actingAs($shared)->post('/app/contexte/organisation', ['organization' => $this->a['organization']->ulid]);
    $this->get('/app/collaborateurs')->assertOk();
    $this->get('/app')->assertInertia(fn (Assert $p) => $p
        ->where('tenant.organization.name', 'Groupe Saveurs')
        ->where('tenant.permissions', fn ($perms) => collect($perms)->contains('employee.invite')));

    $this->post('/app/contexte/organisation', ['organization' => $this->b['organization']->ulid]);
    $this->get('/app/collaborateurs')->assertForbidden();
    $this->get('/app')->assertInertia(fn (Assert $p) => $p
        ->where('tenant.organization.name', 'Le Baobab')
        ->where('tenant.role.key', 'waiter')
        ->where('tenant.permissions', fn ($perms) => ! collect($perms)->contains('employee.invite'))
        ->has('tenant.establishments', 1));
});

it('un utilisateur ne peut pas modifier son propre rôle', function (): void {
    $admin = member($this->a['organization'], role: RoleKey::OrganizationAdmin);
    $manager = member($this->a['organization'], role: RoleKey::EstablishmentManager, establishments: [$this->a['establishments'][0]]);

    $this->actingAs($admin->user)->put("/app/collaborateurs/{$admin->ulid}", ['role' => 'owner'])->assertForbidden();
    $this->actingAs($manager->user)->put("/app/collaborateurs/{$manager->ulid}", ['role' => 'org_admin'])->assertForbidden();
    // Ni promouvoir quelqu'un au-dessus de son propre rang.
    $cashier = member($this->a['organization'], role: RoleKey::Cashier, establishments: [$this->a['establishments'][0]]);
    $this->actingAs($manager->user)->put("/app/collaborateurs/{$cashier->ulid}", ['role' => 'org_admin', 'establishments' => []])
        ->assertSessionHasErrors(['role' => 'Vous ne pouvez pas attribuer ce rôle.']);
    $this->actingAs($admin->user)->post('/app/collaborateurs/invitations', ['email' => 'p@example.com', 'role' => 'owner'])
        ->assertSessionHasErrors('role');

    expect($admin->fresh()?->role->key)->toBe('org_admin')
        ->and($manager->fresh()?->role->key)->toBe('manager')
        ->and($cashier->fresh()?->role->key)->toBe('cashier');
});

it('les résultats de recherche restent isolés', function (): void {
    // « Saveurs » et « Baobab » : rechercher le nom de l'autre organisation ne renvoie rien.
    $this->actingAs($this->a['owner'])->get('/app/etablissements?q=baobab')
        ->assertInertia(fn (Assert $p) => $p->has('establishments', 0));
    $this->actingAs($this->a['owner'])->get('/app/collaborateurs?q='.urlencode($this->b['owner']->email))
        ->assertInertia(fn (Assert $p) => $p->has('members', 0));
    $this->actingAs($this->b['owner'])->get('/app/etablissements?q=a')
        ->assertInertia(fn (Assert $p) => $p->where('establishments', fn ($l) => collect($l)->every(fn ($e) => str_starts_with($e['name'], 'Le Baobab'))));
});

it('les caches ne mélangent pas les organisations', function (): void {
    Cache::flush();
    $this->actingAs($this->a['owner'])->get('/app')->assertInertia(fn (Assert $p) => $p->where('counts.establishments', 3));
    $this->actingAs($this->b['owner'])->get('/app')->assertInertia(fn (Assert $p) => $p->where('counts.establishments', 2));

    $context = app(TenantContext::class);
    $context->set($this->a['owner'], $this->a['membership'], null);
    $keyA = $context->cacheKey('x');
    $context->set($this->b['owner'], $this->b['membership'], null);
    expect($context->cacheKey('x'))->not->toBe($keyA)->toContain((string) $this->b['organization']->id);
});

it('les données partagées par Inertia ne contiennent que l’organisation active', function (): void {
    $this->actingAs($this->a['owner'])->get('/app')->assertInertia(fn (Assert $p) => $p
        ->where('tenant.organization.ulid', $this->a['organization']->ulid)
        ->has('tenant.organizations', 1)
        ->has('tenant.establishments', 3)
        ->where('tenant.establishments', fn ($list) => collect($list)->pluck('name')->doesntContain('Le Baobab Centre')));

    $json = json_encode($this->actingAs($this->a['owner'])->get('/app/organisation')->viewData('page'));
    expect($json)->not->toContain('Le Baobab')->not->toContain($this->b['owner']->email);
});

it('le traitement asynchrone d’invitation porte la bonne organisation', function (): void {
    Notification::fake();
    $this->actingAs($this->a['owner'])->post('/app/collaborateurs/invitations', ['email' => 'nouveau@example.com', 'role' => 'org_admin'])
        ->assertSessionHasNoErrors();

    Notification::assertSentOnDemand(InvitationNotification::class, function (InvitationNotification $n, array $channels, object $notifiable): bool {
        $mail = $n->toMail($notifiable);

        return $n instanceof ShouldQueue
            && $n->invitation->organization_id === $this->a['organization']->id
            && str_contains((string) $mail->subject, 'Groupe Saveurs')
            && ! str_contains(json_encode($mail->toArray()) ?: '', 'Baobab');
    });
});

it('la base interdit d’affecter un établissement d’une autre organisation', function (): void {
    $membership = member($this->a['organization'], role: RoleKey::Cashier);

    expect(fn () => DB::table('establishment_assignments')->insert([
        'organization_id' => $this->a['organization']->id,
        'membership_id' => $membership->id,
        'establishment_id' => $this->b['establishments'][0]->id,
    ]))->toThrow(QueryException::class);

    expect(fn () => DB::table('establishment_assignments')->insert([
        'organization_id' => $this->b['organization']->id,
        'membership_id' => $membership->id,
        'establishment_id' => $this->b['establishments'][0]->id,
    ]))->toThrow(QueryException::class);
});

it('le contexte refuse un établissement d’une autre organisation', function (): void {
    $context = app(TenantContext::class);
    expect(fn () => $context->set($this->a['owner'], $this->a['membership'], $this->b['establishments'][0]))
        ->toThrow(LogicException::class);
    expect(Establishment::query()->count())->toBe(5);
});
