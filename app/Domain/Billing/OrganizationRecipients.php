<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Collection;

final class OrganizationRecipients
{
    /**
     * Propriétaires actifs d'une organisation (destinataires des avis administratifs).
     *
     * @return Collection<int, User>
     */
    public static function owners(Organization $organization): Collection
    {
        return User::query()
            ->whereNull('deactivated_at')
            ->whereHas('memberships', fn ($q) => $q->where('organization_id', $organization->id)
                ->active()
                ->whereHas('role', fn ($r) => $r->where('key', RoleKey::Owner->value)))
            ->get();
    }
}
