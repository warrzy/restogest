<?php

declare(strict_types=1);

namespace App\Domain\Platform;

use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Identity\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/**
 * Espaces de travail accessibles à un utilisateur. Un espace n'est proposé que
 * si sa route existe : on ne redirige jamais vers un module absent.
 */
final class SpaceResolver
{
    /** Modules métier futurs, par rôle opérationnel. */
    private const array OPERATIONAL = [
        'pos' => ['route' => 'pos.index', 'roles' => [RoleKey::Cashier], 'label' => 'Caisse', 'description' => 'Encaisser les commandes.'],
        'waiter' => ['route' => 'waiter.index', 'roles' => [RoleKey::Waiter], 'label' => 'Service en salle', 'description' => 'Prendre les commandes à table.'],
        'kitchen' => ['route' => 'kitchen.index', 'roles' => [RoleKey::Cook], 'label' => 'Cuisine', 'description' => 'Suivre les bons de préparation.'],
    ];

    /** @return list<array{key: string, label: string, description: string, url: string}> */
    public function spaces(User $user): array
    {
        $spaces = [];
        if ($user->isActivePlatformAdmin() && Route::has('super-admin.dashboard')) {
            $spaces[] = ['key' => 'platform', 'label' => 'Administration NABA RESTO', 'description' => 'Organisations, offres, abonnements et site.', 'url' => route('super-admin.dashboard')];
        }

        $memberships = Membership::query()->with(['role', 'organization'])->where('user_id', $user->id)->active()
            ->whereHas('organization', fn ($q) => $q->whereNull('archived_at'))->get();

        if ($memberships->isNotEmpty()) {
            $spaces[] = ['key' => 'app', 'label' => 'Gestion du restaurant', 'description' => $memberships->count() > 1
                ? $memberships->count().' organisations'
                : $memberships->first()->organization->name, 'url' => route('app.dashboard')];
        }

        $roles = $memberships->map(fn (Membership $m): RoleKey => $m->role->roleKey())->all();
        foreach (self::OPERATIONAL as $key => $space) {
            if (Route::has($space['route']) && array_intersect(array_map(fn (RoleKey $r) => $r->value, $space['roles']), array_map(fn (RoleKey $r) => $r->value, $roles)) !== []) {
                $spaces[] = ['key' => $key, 'label' => $space['label'], 'description' => $space['description'], 'url' => route($space['route'])];
            }
        }

        return $spaces;
    }

    /** URL d'atterrissage après connexion. */
    public function home(User $user): string
    {
        $spaces = $this->spaces($user);

        return match (count($spaces)) {
            0 => route('onboarding.show'),
            1 => $spaces[0]['url'],
            default => route('spaces.index'),
        };
    }
}
