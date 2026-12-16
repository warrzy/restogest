<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Models\Membership;
use App\Domain\Platform\PlatformMetrics;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\TenantContext;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    /** @var string */
    protected $rootView = 'app';

    /**
     * Props partagées. Ne contiennent QUE des données de l'utilisateur courant
     * et de son organisation active (testé : tests/Feature/Tenancy).
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        /** @var User|null $user */
        $user = $request->user();
        $context = app(TenantContext::class);

        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name'),
                'locale' => app()->getLocale(),
                'version' => config('app.version'),
            ],
            'flash' => fn (): array => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'auth' => fn (): ?array => $user === null ? null : [
                'user' => [
                    'ulid' => $user->ulid,
                    'name' => $user->name,
                    'first_name' => $user->first_name,
                    'email' => $user->email,
                    'initials' => $user->initials(),
                    'avatar_url' => $user->avatar_path !== null ? route('media.avatar', ['user' => $user->ulid, 'v' => md5($user->avatar_path)]) : null,
                    'email_verified' => $user->hasVerifiedEmail(),
                    'is_platform_admin' => $user->isActivePlatformAdmin(),
                ],
            ],
            'platform' => fn (): ?array => $user !== null && $user->isActivePlatformAdmin() && $request->routeIs('super-admin.*') && ! $request->routeIs('super-admin.2fa.setup', 'super-admin.2fa.challenge')
                ? ['notifications' => app(PlatformMetrics::class)->notifications(), 'has_app' => $user->memberships()->active()->exists()]
                : null,
            'tenant' => fn (): ?array => $user === null || ! $context->isResolved() ? null : $this->tenant($user, $context),
            'invitations' => fn (): array => $user === null || ! $user->hasVerifiedEmail() ? [] : Invitation::query()
                ->with(['organization:id,name', 'role:id,name'])
                ->pending()
                ->whereRaw('lower(email) = ?', [Str::lower($user->email)])
                ->get()
                ->map(fn (Invitation $i): array => [
                    'ulid' => $i->ulid,
                    'organization' => $i->organization->name,
                    'role' => $i->role->name,
                ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function tenant(User $user, TenantContext $context): array
    {
        $organization = $context->organization();
        $establishment = $context->establishment();

        return [
            'organization' => [
                'ulid' => $organization->ulid,
                'name' => $organization->name,
                'logo_url' => $organization->logo_path !== null
                    ? route('media.organization-logo', ['organization' => $organization->ulid, 'v' => md5($organization->logo_path)])
                    : null,
            ],
            'role' => ['key' => $context->membership()->role->key, 'name' => $context->membership()->role->name],
            'permissions' => $context->permissions(),
            'organizations' => Membership::query()
                ->with('organization:id,ulid,name')
                ->where('user_id', $user->id)
                ->active()
                ->whereHas('organization', fn ($q) => $q->whereNull('archived_at'))
                ->get()
                ->map(fn (Membership $m): array => ['ulid' => $m->organization->ulid, 'name' => $m->organization->name])
                ->sortBy('name')->values()->all(),
            'establishment' => $establishment === null ? null : ['ulid' => $establishment->ulid, 'name' => $establishment->name],
            'establishments' => $context->selectableEstablishments()
                ->map(fn (Establishment $e): array => ['ulid' => $e->ulid, 'name' => $e->name])->all(),
        ];
    }
}
