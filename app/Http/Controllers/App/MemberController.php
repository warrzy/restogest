<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\AccessRules;
use App\Domain\Identity\Actions\InviteCollaborator;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Models\Membership;
use App\Domain\Identity\Models\Role;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\TenantContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Database\Ids;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Module Collaborateurs : appartenances et invitations de l'organisation active. */
final class MemberController extends Controller
{
    public function index(Request $request, TenantContext $context, AccessRules $rules): Response
    {
        Gate::authorize(Permission::EmployeeView->value);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $query = Membership::query()
            ->with(['user:id,ulid,name,first_name,last_name,email,avatar_path', 'role', 'establishments:id,name'])
            ->where('organization_id', $context->organizationId())
            ->orderBy('created_at');
        // Un responsable limité ne voit que les collaborateurs de ses établissements (et lui-même).
        if (! $context->coversAllEstablishments()) {
            $ids = $context->assignedEstablishmentIds();
            $query->where(fn ($q) => $q->whereKey($context->membership()->id)
                ->orWhereHas('establishments', fn ($e) => $e->whereIn('establishments.id', $ids)));
        }
        if (($filters['q'] ?? '') !== '') {
            $term = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_strtolower((string) $filters['q'])).'%';
            $query->whereHas('user', fn ($u) => $u->whereRaw('lower(name) like ?', [$term])->orWhereRaw('lower(email) like ?', [$term]));
        }
        if (($filters['status'] ?? '') === 'active') {
            $query->whereNull('deactivated_at');
        } elseif (($filters['status'] ?? '') === 'inactive') {
            $query->whereNotNull('deactivated_at');
        }

        $canInvite = $context->can(Permission::EmployeeInvite);
        $invitations = $canInvite
            ? Invitation::query()->with(['role', 'establishments:id,name'])
                ->where('organization_id', $context->organizationId())
                ->whereNull('accepted_at')->whereNull('revoked_at')
                ->when(! $context->coversAllEstablishments(), fn ($q) => $q->where('invited_by', $context->user()->id))
                ->latest('id')->get()
            : collect();

        return Inertia::render('app/members/Index', [
            'members' => $query->get()->map(fn (Membership $m): array => [
                'ulid' => $m->ulid,
                'name' => $m->user->name,
                'email' => $m->user->email,
                'avatar_url' => $m->user->avatar_path !== null ? route('media.avatar', ['user' => $m->user->ulid]) : null,
                'initials' => $m->user->initials(),
                'role' => ['key' => $m->role->key, 'name' => $m->role->name],
                'establishments' => $m->coversAllEstablishments() ? null : $m->establishments->pluck('name'),
                'is_active' => $m->isActive(),
                'is_self' => $m->id === $context->membership()->id,
                'can_manage' => $rules->canManage($m),
            ]),
            'invitations' => $invitations->map(fn (Invitation $i): array => [
                'ulid' => $i->ulid,
                'email' => $i->email,
                'role' => $i->role->name,
                'establishments' => $i->all_establishments ? null : $i->establishments->pluck('name'),
                'status' => $i->status(),
                'expires_at' => $i->expires_at->toIso8601String(),
                'send_count' => $i->send_count,
            ]),
            'filters' => ['q' => $filters['q'] ?? '', 'status' => $filters['status'] ?? ''],
            'can' => ['invite' => $canInvite],
        ]);
    }

    public function create(TenantContext $context, AccessRules $rules): Response
    {
        Gate::authorize(Permission::EmployeeInvite->value);

        return Inertia::render('app/members/Invite', $this->formOptions($context, $rules));
    }

    public function store(Request $request, TenantContext $context, AccessRules $rules, InviteCollaborator $invite): RedirectResponse
    {
        Gate::authorize(Permission::EmployeeInvite->value);
        /** @var User $user */
        $user = $request->user();
        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['email' => 'Confirmez votre adresse e-mail avant d’inviter des collaborateurs.']);
        }

        [$role, $all, $establishmentIds] = $this->validateAccess($request, $context, $rules, ['email' => ['required', 'email', 'max:255']]);
        $invite->handle($user, $context->organizationId(), $request->string('email')->value(), $role, $all, $establishmentIds);

        return redirect()->route('app.members.index')->with('success', 'Invitation envoyée à '.$request->string('email')->lower()->value().'.');
    }

    public function edit(Membership $membership, TenantContext $context, AccessRules $rules): Response
    {
        Gate::authorize(Permission::EmployeeUpdate->value);
        abort_unless($rules->canManage($membership), 403);

        return Inertia::render('app/members/Edit', [
            ...$this->formOptions($context, $rules),
            'member' => [
                'ulid' => $membership->ulid,
                'name' => $membership->user->name,
                'email' => $membership->user->email,
                'role' => $membership->role->key,
                'all_establishments' => $membership->all_establishments,
                'establishments' => $membership->establishments()->pluck('establishments.ulid'),
                'is_active' => $membership->isActive(),
            ],
        ]);
    }

    public function update(Request $request, Membership $membership, TenantContext $context, AccessRules $rules, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize(Permission::EmployeeUpdate->value);
        abort_unless($rules->canManage($membership), 403);
        [$role, $all, $establishmentIds] = $this->validateAccess($request, $context, $rules);

        if ($role->id !== $membership->role_id) {
            Gate::authorize(Permission::RoleAssign->value);
            if ($rules->isLastActiveOwner($membership)) {
                throw ValidationException::withMessages(['role' => 'Le dernier propriétaire actif ne peut pas changer de rôle.']);
            }
        }

        $previousRole = $membership->role->key;
        DB::transaction(function () use ($membership, $role, $all, $establishmentIds): void {
            $membership->forceFill(['role_id' => $role->id, 'all_establishments' => $role->isOrganizationWide() || $all])->save();
            $membership->syncEstablishments($membership->all_establishments ? [] : $establishmentIds);
        });
        $audit->handle('membership.updated', $request->user(), $context->organizationId(), $membership, [
            'role_from' => $previousRole, 'role_to' => $role->key,
        ]);

        return redirect()->route('app.members.index')->with('success', 'Accès de '.$membership->user->name.' mis à jour.');
    }

    public function deactivate(Request $request, Membership $membership, TenantContext $context, AccessRules $rules, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize(Permission::EmployeeDeactivate->value);
        abort_unless($rules->canManage($membership), 403);
        if ($rules->isLastActiveOwner($membership)) {
            throw ValidationException::withMessages(['membership' => 'Le dernier propriétaire actif ne peut pas être désactivé.']);
        }

        $membership->forceFill(['deactivated_at' => now()])->save();
        $audit->handle('membership.deactivated', $request->user(), $context->organizationId(), $membership);

        return back()->with('success', $membership->user->name.' a été désactivé(e).');
    }

    public function reactivate(Request $request, Membership $membership, TenantContext $context, AccessRules $rules, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize(Permission::EmployeeDeactivate->value);
        abort_unless($rules->canManage($membership), 403);

        $membership->forceFill(['deactivated_at' => null])->save();
        $audit->handle('membership.reactivated', $request->user(), $context->organizationId(), $membership);

        return back()->with('success', $membership->user->name.' a été réactivé(e).');
    }

    public function resendInvitation(Request $request, Invitation $invitation, InviteCollaborator $invite): RedirectResponse
    {
        Gate::authorize(Permission::EmployeeInvite->value);
        /** @var User $user */
        $user = $request->user();
        $invite->resend($user, $invitation);

        return back()->with('success', "Invitation renvoyée à {$invitation->email}.");
    }

    public function revokeInvitation(Request $request, Invitation $invitation, TenantContext $context, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize(Permission::EmployeeInvite->value);
        if ($invitation->accepted_at !== null || $invitation->revoked_at !== null) {
            throw ValidationException::withMessages(['invitation' => 'Cette invitation ne peut plus être annulée.']);
        }

        $invitation->forceFill(['revoked_at' => now()])->save();
        $audit->handle('invitation.revoked', $request->user(), $context->organizationId(), $invitation);

        return back()->with('success', "Invitation de {$invitation->email} annulée.");
    }

    public function roles(TenantContext $context): Response
    {
        Gate::authorize(Permission::RoleView->value);
        $roles = Role::query()->orderByDesc('rank')->get();

        return Inertia::render('app/roles/Index', [
            'roles' => $roles->map(fn (Role $r): array => [
                'key' => $r->key,
                'name' => $r->name,
                'description' => $r->description,
                'scope' => $r->scope,
                'permissions' => $r->permissionKeys(),
            ]),
            'permissions' => collect(Permission::cases())->map(fn (Permission $p): array => [
                'key' => $p->value,
                'label' => $p->label(),
                'group' => Permission::groupLabel($p->group()),
                'available' => in_array($p->group(), ['organization', 'establishment', 'employee', 'role', 'audit'], true),
            ]),
            'currentRole' => $context->membership()->role->key,
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array{0: Role, 1: bool, 2: list<int>}
     */
    private function validateAccess(Request $request, TenantContext $context, AccessRules $rules, array $extra = []): array
    {
        $validated = $request->validate([
            ...$extra,
            'role' => ['required', Rule::in(array_column(RoleKey::cases(), 'value'))],
            'all_establishments' => ['boolean'],
            'establishments' => ['array'],
            'establishments.*' => ['string'],
        ]);

        $role = Role::query()->where('key', $validated['role'])->firstOrFail();
        if (! $rules->canAssignRole($role)) {
            throw ValidationException::withMessages(['role' => 'Vous ne pouvez pas attribuer ce rôle.']);
        }

        $all = $role->isOrganizationWide() || (bool) ($validated['all_establishments'] ?? false);
        // Résolution des établissements dans le périmètre de l'acteur uniquement.
        $ulids = (array) ($validated['establishments'] ?? []);
        $establishmentIds = Ids::list($context->establishmentsQuery()->whereIn('ulid', $ulids)->pluck('id'));
        if (count($establishmentIds) !== count(array_unique($ulids))) {
            throw ValidationException::withMessages(['establishments' => 'Un ou plusieurs établissements sont introuvables.']);
        }
        if (! $all && $establishmentIds === []) {
            throw ValidationException::withMessages(['establishments' => 'Sélectionnez au moins un établissement.']);
        }
        if (! $rules->canGrantEstablishments($establishmentIds, $all)) {
            throw ValidationException::withMessages(['establishments' => 'Vous ne pouvez pas donner accès à ces établissements.']);
        }

        return [$role, $all, $all ? [] : $establishmentIds];
    }

    /** @return array<string, mixed> */
    private function formOptions(TenantContext $context, AccessRules $rules): array
    {
        return [
            'roles' => $rules->assignableRoles()->map(fn (Role $r): array => [
                'key' => $r->key, 'name' => $r->name, 'description' => $r->description, 'scope' => $r->scope,
            ])->values(),
            'establishments' => $context->establishmentsQuery()->orderBy('name')->get()->map(fn (Establishment $e): array => [
                'ulid' => $e->ulid, 'name' => $e->name, 'is_active' => $e->is_active,
            ]),
            'canGrantAll' => $context->coversAllEstablishments(),
        ];
    }
}
