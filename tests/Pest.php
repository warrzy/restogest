<?php

declare(strict_types=1);

use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Identity\Models\Membership;
use App\Domain\Identity\Models\Role;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Configuration Pest
|--------------------------------------------------------------------------
| Les tests Feature utilisent la base PostgreSQL de test (restogest_test),
| réinitialisée par RefreshDatabase dans une transaction.
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)->in('Unit');

/**
 * Crée une organisation avec ses établissements et son propriétaire.
 *
 * @param  list<string>  $establishments
 * @return array{organization: Organization, owner: User, establishments: list<Establishment>, membership: Membership}
 */
function tenant(string $name = 'Groupe Test', array $establishments = ['Site A', 'Site B']): array
{
    $organization = Organization::factory()->create(['name' => $name]);
    $created = array_map(
        fn (string $n): Establishment => Establishment::factory()->for($organization)->create(['name' => $n]),
        $establishments,
    );
    $owner = User::factory()->create();
    $membership = member($organization, $owner, RoleKey::Owner);

    return ['organization' => $organization, 'owner' => $owner, 'establishments' => $created, 'membership' => $membership];
}

/**
 * Rattache un utilisateur à une organisation avec un rôle et, pour un rôle
 * d'établissement, des affectations.
 *
 * @param  list<Establishment>  $establishments
 */
function member(Organization $organization, ?User $user = null, RoleKey $role = RoleKey::Cashier, array $establishments = [], bool $all = false): Membership
{
    $user ??= User::factory()->create();
    $membership = Membership::query()->create([
        'organization_id' => $organization->id,
        'user_id' => $user->id,
        'role_id' => Role::byKey($role)->id,
        'all_establishments' => $all || $role->scope() === 'organization',
    ]);
    $membership->syncEstablishments(array_map(fn (Establishment $e): int => $e->id, $establishments));

    return $membership->load(['user', 'role']);
}
