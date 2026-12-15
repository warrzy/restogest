<?php

declare(strict_types=1);

namespace App\Domain\Identity;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Identity\Models\Membership;
use App\Domain\Identity\Models\Role;
use App\Domain\Tenancy\TenantContext;
use App\Support\Database\Ids;
use Illuminate\Database\Eloquent\Collection;

/**
 * Règles de délégation (moindre privilège) :
 * - on n'attribue qu'un rôle de rang strictement inférieur au sien
 *   (le propriétaire peut nommer un autre propriétaire) ;
 * - un rôle limité à des établissements ne délègue que des rôles de même
 *   portée, sur ses propres établissements ;
 * - personne ne modifie son propre rôle ni ne se désactive ;
 * - le dernier propriétaire actif ne peut être ni rétrogradé ni désactivé.
 */
final readonly class AccessRules
{
    public function __construct(private TenantContext $context) {}

    /** @return Collection<int, Role> */
    public function assignableRoles(): Collection
    {
        if (! $this->context->can(Permission::RoleAssign) && ! $this->context->can(Permission::EmployeeInvite)) {
            return new Collection;
        }

        return Role::query()
            ->orderByDesc('rank')
            ->get()
            ->filter(fn (Role $role): bool => $this->canAssignRole($role))
            ->values();
    }

    public function canAssignRole(Role $role): bool
    {
        $actor = $this->context->membership()->role;

        if ($actor->key === RoleKey::Owner->value) {
            return true;
        }
        if ($role->rank >= $actor->rank) {
            return false;
        }

        // Un responsable limité à ses établissements ne délègue que des rôles d'établissement.
        return $this->context->coversAllEstablishments() || ! $role->isOrganizationWide();
    }

    /**
     * Les établissements demandés sont-ils tous accessibles à l'acteur ?
     *
     * @param  list<int>  $establishmentIds
     */
    public function canGrantEstablishments(array $establishmentIds, bool $allEstablishments): bool
    {
        if ($this->context->coversAllEstablishments()) {
            return true;
        }
        if ($allEstablishments) {
            return false;
        }

        return array_diff($establishmentIds, $this->context->assignedEstablishmentIds()) === [];
    }

    /** L'acteur peut-il gérer (modifier, désactiver) cette appartenance ? */
    public function canManage(Membership $target): bool
    {
        if (! $this->context->isResolved() || $target->organization_id !== $this->context->organizationId()) {
            return false;
        }
        $actor = $this->context->membership();
        if ($target->id === $actor->id) {
            return false;
        }
        if ($actor->role->key === RoleKey::Owner->value) {
            return true;
        }
        if ($target->role->rank >= $actor->role->rank) {
            return false;
        }
        if ($this->context->coversAllEstablishments()) {
            return true;
        }
        if ($target->coversAllEstablishments()) {
            return false;
        }
        $targetIds = Ids::list($target->establishments()->pluck('establishments.id'));

        return $targetIds !== [] && array_diff($targetIds, $this->context->assignedEstablishmentIds()) === [];
    }

    public function isLastActiveOwner(Membership $membership): bool
    {
        if (! $membership->isActive() || $membership->role->key !== RoleKey::Owner->value) {
            return false;
        }

        $ownerRoleId = Role::byKey(RoleKey::Owner)->id;

        return Membership::query()
            ->where('organization_id', $membership->organization_id)
            ->where('role_id', $ownerRoleId)
            ->active()
            ->whereKeyNot($membership->id)
            ->doesntExist();
    }
}
