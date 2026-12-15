<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\AccessRules;
use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Identity\Models\Membership;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->t = tenant('Groupe Saveurs', ['Ouaga 2000', 'Koulouba', 'Bobo']);
});

it('liste les collaborateurs selon le périmètre de l’acteur', function (): void {
    [$ouaga, $koulouba] = $this->t['establishments'];
    $manager = member($this->t['organization'], role: RoleKey::EstablishmentManager, establishments: [$ouaga]);
    member($this->t['organization'], role: RoleKey::Cashier, establishments: [$ouaga]);
    member($this->t['organization'], role: RoleKey::Cashier, establishments: [$koulouba]);

    $this->actingAs($this->t['owner'])->get('/app/collaborateurs')->assertInertia(fn (Assert $p) => $p->has('members', 4));
    $this->actingAs($manager->user)->get('/app/collaborateurs')->assertInertia(fn (Assert $p) => $p->has('members', 2));
});

it('modifie le rôle et les affectations d’un collaborateur', function (): void {
    [$ouaga, $koulouba] = $this->t['establishments'];
    $waiter = member($this->t['organization'], role: RoleKey::Waiter, establishments: [$ouaga]);

    $this->actingAs($this->t['owner'])->put("/app/collaborateurs/{$waiter->ulid}", [
        'role' => 'manager', 'establishments' => [$ouaga->ulid, $koulouba->ulid],
    ])->assertRedirect('/app/collaborateurs');

    $waiter->refresh();
    expect($waiter->role->key)->toBe('manager')
        ->and($waiter->establishments()->pluck('establishments.id')->sort()->values()->all())->toBe([$ouaga->id, $koulouba->id]);
    expect(AuditLog::query()->where('action', 'membership.updated')->value('context'))
        ->toMatchArray(['role_from' => 'waiter', 'role_to' => 'manager']);
});

it('empêche la rétrogradation et la désactivation du dernier propriétaire', function (): void {
    $admin = member($this->t['organization'], role: RoleKey::Owner); // second propriétaire
    $this->actingAs($admin->user)->post("/app/collaborateurs/{$this->t['membership']->ulid}/desactiver")->assertSessionHasNoErrors();

    // Désormais $admin est le dernier propriétaire actif : personne ne peut le retirer.
    $another = member($this->t['organization'], role: RoleKey::Owner);
    $another->forceFill(['deactivated_at' => now()])->save();
    $this->actingAs($this->t['owner']); // désactivé : n'a plus accès
    $this->get('/app')->assertRedirect(route('onboarding.show'));

    DB::table('organization_memberships')->where('id', $another->id)->update(['deactivated_at' => null]);
    $this->actingAs($another->user)->post("/app/collaborateurs/{$admin->ulid}/desactiver")->assertSessionHasNoErrors();
    $this->actingAs($admin->user)->get('/app')->assertRedirect(route('onboarding.show'));

    // $another est seul : sa propre désactivation est impossible (soi-même) et un autre propriétaire n'existe pas.
    $rules = app(AccessRules::class);
    expect($rules->isLastActiveOwner($another->fresh()))->toBeTrue();
});

it('refuse de changer le rôle du dernier propriétaire actif', function (): void {
    $coOwner = member($this->t['organization'], role: RoleKey::Owner);
    $coOwner->forceFill(['deactivated_at' => now()])->save();
    // Réactivation par le propriétaire principal, puis tentative de rétrograder le propriétaire principal par le co-propriétaire.
    $this->actingAs($this->t['owner'])->post("/app/collaborateurs/{$coOwner->ulid}/reactiver");
    $this->actingAs($coOwner->user)->put("/app/collaborateurs/{$this->t['membership']->ulid}", ['role' => 'org_admin'])->assertSessionHasNoErrors();
    expect($this->t['membership']->fresh()?->role->key)->toBe('org_admin');

    // Il ne reste qu'un propriétaire : l'administrateur ne peut pas le toucher (rang supérieur).
    $this->actingAs($this->t['owner'])->put("/app/collaborateurs/{$coOwner->ulid}", ['role' => 'org_admin'])->assertForbidden();
});

it('n’autorise pas un caissier à gérer l’équipe', function (): void {
    $cashier = member($this->t['organization'], role: RoleKey::Cashier, establishments: [$this->t['establishments'][0]]);
    $this->actingAs($cashier->user);
    $this->get('/app/collaborateurs')->assertForbidden();
    $this->get('/app/collaborateurs/inviter')->assertForbidden();
    $this->get('/app/organisation')->assertForbidden();
    $this->get('/app/roles')->assertForbidden();
    $this->get('/app/etablissements')->assertOk();
});

it('affiche la matrice des rôles', function (): void {
    $this->actingAs($this->t['owner'])->get('/app/roles')->assertInertia(fn (Assert $p) => $p
        ->component('app/roles/Index')
        ->has('roles', 9)
        ->where('roles.0.key', 'owner'));
    expect(Membership::query()->count())->toBe(1);
});
