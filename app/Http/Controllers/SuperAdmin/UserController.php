<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Models\Membership;
use App\Domain\Platform\ActivityLabels;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->only(['q', 'status', 'role']);
        $query = User::query()->withCount(['memberships' => fn ($q) => $q->active()]);
        if (is_string($filters['q'] ?? null) && trim($filters['q']) !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim($filters['q']))).'%';
            $query->where(fn ($w) => $w->whereRaw('lower(name) like ?', [$like])->orWhereRaw('lower(email) like ?', [$like])->orWhereRaw('coalesce(phone, \'\') like ?', [$like]));
        }
        match ($filters['status'] ?? null) {
            'suspended' => $query->whereNotNull('deactivated_at'),
            'active' => $query->whereNull('deactivated_at'),
            'unverified' => $query->whereNull('email_verified_at'),
            default => null,
        };
        if (($filters['role'] ?? null) === 'platform') {
            $query->where('is_platform_admin', true);
        }

        return Inertia::render('super-admin/users/Index', [
            'users' => $query->latest('id')->paginate(25)->withQueryString()->through(fn (User $u): array => $this->row($u)),
            'filters' => $filters,
        ]);
    }

    public function show(User $user): Response
    {
        $memberships = Membership::query()->with(['organization:id,ulid,name,suspended_at', 'role:id,name'])->where('user_id', $user->id)->get();

        return Inertia::render('super-admin/users/Show', [
            'user' => [
                ...$this->row($user->loadCount(['memberships' => fn ($q) => $q->active()])),
                'phone' => $user->phone,
                'deactivation_reason' => $user->deactivation_reason,
                'two_factor' => $user->hasTwoFactorEnabled(),
                'sessions_revoked_at' => $user->sessions_revoked_at?->toIso8601String(),
            ],
            'memberships' => $memberships->map(fn (Membership $m): array => [
                'organization' => $m->organization->name,
                'organization_ulid' => $m->organization->ulid,
                'organization_suspended' => $m->organization->suspended_at !== null,
                'role' => $m->role->name,
                'active' => $m->deactivated_at === null,
                'since' => $m->created_at->toIso8601String(),
            ])->all(),
            'history' => AuditLog::query()->with('user:id,name')
                ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere(fn ($s) => $s->where('subject_type', 'User')->where('subject_id', $user->id)))
                ->latest('id')->limit(60)->get()
                ->map(fn (AuditLog $l): array => ['id' => $l->id, 'label' => ActivityLabels::label($l->action), 'user' => $l->user?->name, 'at' => $l->created_at->toIso8601String(), 'ip' => $l->ip_address])->all(),
        ]);
    }

    public function suspend(Request $request, User $user, RecordAudit $audit): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $this->guardLastPlatformAdmin($user);
        abort_if($request->user()?->is($user) === true, 422, 'Vous ne pouvez pas suspendre votre propre compte.');
        $user->forceFill([
            'deactivated_at' => now(),
            'deactivation_reason' => $data['reason'],
            'sessions_revoked_at' => now(),
            'remember_token' => Str::random(60),
        ])->save();
        $this->forgetSessions($user);
        $audit->handle('user.suspended', $request->user(), null, $user, ['reason' => $data['reason']]);

        return back()->with('success', "Le compte de {$user->name} est suspendu et ses sessions sont fermées.");
    }

    public function reactivate(Request $request, User $user, RecordAudit $audit): RedirectResponse
    {
        $user->forceFill(['deactivated_at' => null, 'deactivation_reason' => null])->save();
        $audit->handle('user.reactivated', $request->user(), null, $user);

        return back()->with('success', "Le compte de {$user->name} est réactivé.");
    }

    public function revokeSessions(Request $request, User $user, RecordAudit $audit): RedirectResponse
    {
        $user->forceFill(['sessions_revoked_at' => now(), 'remember_token' => Str::random(60)])->save();
        $this->forgetSessions($user);
        $audit->handle('user.sessions_revoked', $request->user(), null, $user);

        return back()->with('success', 'Toutes les sessions ouvertes de ce compte seront fermées à leur prochaine requête.');
    }

    public function sendPasswordReset(Request $request, User $user, RecordAudit $audit): RedirectResponse
    {
        $status = Password::broker()->sendResetLink(['email' => $user->email]);
        $audit->handle('user.password_reset_sent', $request->user(), null, $user, ['status' => $status]);

        return back()->with($status === Password::RESET_LINK_SENT ? 'success' : 'error', $status === Password::RESET_LINK_SENT
            ? 'Lien de réinitialisation envoyé. Aucun mot de passe n\'est visible ni modifiable par l\'administration.'
            : 'Envoi impossible pour le moment (limite de fréquence atteinte). Réessayez plus tard.');
    }

    public function togglePlatformAdmin(Request $request, User $user, RecordAudit $audit): RedirectResponse
    {
        if ($user->is_platform_admin) {
            $this->guardLastPlatformAdmin($user);
            $user->forceFill(['is_platform_admin' => false, 'sessions_revoked_at' => now()])->save();
            $audit->handle('platform.admin_revoked', $request->user(), null, $user);

            return back()->with('success', "{$user->name} n'est plus administrateur de la plateforme.");
        }
        abort_if($user->deactivated_at !== null || $user->email_verified_at === null, 422, 'Le compte doit être actif et vérifié.');
        $user->forceFill(['is_platform_admin' => true])->save();
        $audit->handle('platform.admin_granted', $request->user(), null, $user);

        return back()->with('success', "{$user->name} est administrateur de la plateforme. La double authentification lui sera imposée.");
    }

    /** Le dernier administrateur de plateforme actif ne peut être ni suspendu ni rétrogradé. */
    private function guardLastPlatformAdmin(User $user): void
    {
        if (! $user->isActivePlatformAdmin()) {
            return;
        }
        $others = User::query()->where('is_platform_admin', true)->whereNull('deactivated_at')->whereKeyNot($user->id)->count();
        if ($others === 0) {
            throw ValidationException::withMessages(['user' => 'Impossible : c\'est le dernier administrateur de la plateforme actif.']);
        }
    }

    private function forgetSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table((string) config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }

    /** @return array<string, mixed> */
    private function row(User $u): array
    {
        return [
            'ulid' => $u->ulid,
            'name' => $u->name,
            'email' => $u->email,
            'initials' => $u->initials(),
            'status' => $u->deactivated_at !== null ? 'suspended' : ($u->email_verified_at === null ? 'unverified' : 'active'),
            'is_platform_admin' => $u->is_platform_admin,
            'organizations_count' => (int) ($u->memberships_count ?? 0),
            'last_login_at' => $u->last_login_at?->toIso8601String(),
            'created_at' => $u->created_at?->toIso8601String(),
        ];
    }
}
