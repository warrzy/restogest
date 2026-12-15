<?php

declare(strict_types=1);

namespace App\Domain\Tenancy;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\Membership;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use App\Support\Database\Ids;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use LogicException;

/**
 * Contexte tenant de la requête courante, résolu exclusivement côté serveur
 * (ResolveTenantContext) à partir de l'utilisateur authentifié et de ses
 * appartenances actives. Aucune valeur transmise par le client n'est utilisée
 * sans être revérifiée ici.
 */
final class TenantContext
{
    private ?User $user = null;

    private ?Membership $membership = null;

    private ?Establishment $establishment = null;

    /** @var list<string>|null */
    private ?array $permissions = null;

    /** @var list<int>|null */
    private ?array $assignedEstablishmentIds = null;

    public function set(User $user, Membership $membership, ?Establishment $establishment): void
    {
        if ($membership->user_id !== $user->id || ! $membership->isActive()) {
            throw new LogicException('Appartenance invalide pour le contexte tenant.');
        }
        if ($establishment !== null && $establishment->organization_id !== $membership->organization_id) {
            throw new LogicException("L'établissement n'appartient pas à l'organisation active.");
        }

        $this->user = $user;
        $this->membership = $membership;
        $this->establishment = $establishment;
        $this->permissions = null;
        $this->assignedEstablishmentIds = null;
    }

    public function clear(): void
    {
        $this->user = null;
        $this->membership = null;
        $this->establishment = null;
        $this->permissions = null;
        $this->assignedEstablishmentIds = null;
    }

    public function isResolved(): bool
    {
        return $this->membership !== null;
    }

    public function user(): User
    {
        return $this->user ?? throw new LogicException('Contexte tenant non résolu.');
    }

    public function membership(): Membership
    {
        return $this->membership ?? throw new LogicException('Contexte tenant non résolu.');
    }

    public function organization(): Organization
    {
        return $this->membership()->organization;
    }

    public function organizationId(): int
    {
        return $this->membership()->organization_id;
    }

    public function establishment(): ?Establishment
    {
        return $this->establishment;
    }

    /** @return list<string> */
    public function permissions(): array
    {
        if (! $this->isResolved()) {
            return [];
        }

        return $this->permissions ??= $this->membership()->role->permissionKeys();
    }

    public function can(Permission $permission): bool
    {
        return in_array($permission->value, $this->permissions(), true);
    }

    public function coversAllEstablishments(): bool
    {
        return $this->isResolved() && $this->membership()->coversAllEstablishments();
    }

    /** @return list<int> */
    public function assignedEstablishmentIds(): array
    {
        if (! $this->isResolved()) {
            return [];
        }

        return $this->assignedEstablishmentIds ??= Ids::list($this->membership()->establishments()->pluck('establishments.id'));
    }

    /**
     * Établissements de l'organisation active accessibles à l'utilisateur
     * (actifs et inactifs).
     *
     * @return Builder<Establishment>
     */
    public function establishmentsQuery(): Builder
    {
        $query = Establishment::query()->where('organization_id', $this->organizationId());

        if (! $this->coversAllEstablishments()) {
            $query->whereIn('id', $this->assignedEstablishmentIds());
        }

        return $query;
    }

    /** @return Collection<int, Establishment> */
    public function selectableEstablishments(): Collection
    {
        return $this->establishmentsQuery()->where('is_active', true)->orderBy('name')->get();
    }

    public function canAccessEstablishment(Establishment $establishment): bool
    {
        if (! $this->isResolved() || $establishment->organization_id !== $this->organizationId()) {
            return false;
        }

        return $this->coversAllEstablishments()
            || in_array($establishment->id, $this->assignedEstablishmentIds(), true);
    }

    /** Clé de cache isolée par organisation (jamais partagée entre tenants). */
    public function cacheKey(string $key): string
    {
        return "tenant:{$this->organizationId()}:{$key}";
    }
}
