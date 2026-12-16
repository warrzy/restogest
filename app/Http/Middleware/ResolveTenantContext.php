<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Identity\Models\Membership;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\TenantContext;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Résout l'organisation et l'établissement actifs pour l'espace de gestion.
 * S'exécute avant la résolution des paramètres de route (priorité définie
 * dans bootstrap/app.php) afin que les liaisons de modèles soient restreintes
 * au contexte.
 */
final class ResolveTenantContext
{
    public const string SESSION_ORGANIZATION = 'tenant.organization_id';

    public const string SESSION_ESTABLISHMENT = 'tenant.establishment_id';

    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->context->clear();

        /** @var User|null $user */
        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }

        $membership = $this->resolveMembership($request, $user);
        if ($membership === null) {
            $this->context->clear();
            if ($this->hasOnlySuspendedOrganizations($user)) {
                return redirect()->route('account.suspended');
            }

            return redirect()->route('onboarding.show');
        }

        $establishment = $this->resolveEstablishment($request, $user, $membership);
        $this->context->set($user, $membership, $establishment);

        return $next($request);
    }

    private function resolveMembership(Request $request, User $user): ?Membership
    {
        $active = Membership::query()
            ->with(['role', 'organization'])
            ->where('user_id', $user->id)
            ->active()
            ->whereHas('organization', fn ($q) => $q->whereNull('archived_at')->whereNull('suspended_at'))
            ->orderBy('created_at')
            ->get();

        if ($active->isEmpty()) {
            return null;
        }

        $wanted = $request->session()->get(self::SESSION_ORGANIZATION) ?? $user->current_organization_id;
        $membership = $active->firstWhere('organization_id', $wanted) ?? $active->first();

        if ($request->session()->get(self::SESSION_ORGANIZATION) !== $membership->organization_id) {
            $request->session()->put(self::SESSION_ORGANIZATION, $membership->organization_id);
        }
        if ($user->current_organization_id !== $membership->organization_id) {
            $user->forceFill(['current_organization_id' => $membership->organization_id])->saveQuietly();
        }

        return $membership;
    }

    private function resolveEstablishment(Request $request, User $user, Membership $membership): ?Establishment
    {
        $query = Establishment::query()
            ->where('organization_id', $membership->organization_id)
            ->where('is_active', true);
        if (! $membership->coversAllEstablishments()) {
            $query->whereIn('id', $membership->establishments()->select('establishments.id'));
        }

        $wanted = $request->session()->get(self::SESSION_ESTABLISHMENT) ?? $user->current_establishment_id;
        $establishment = $wanted !== null ? (clone $query)->whereKey($wanted)->first() : null;
        $establishment ??= $query->orderBy('name')->first();

        $request->session()->put(self::SESSION_ESTABLISHMENT, $establishment?->id);
        if ($user->current_establishment_id !== $establishment?->id) {
            $user->forceFill(['current_establishment_id' => $establishment?->id])->saveQuietly();
        }

        return $establishment;
    }

    private function hasOnlySuspendedOrganizations(User $user): bool
    {
        return Membership::query()->where('user_id', $user->id)->active()
            ->whereHas('organization', fn ($q) => $q->whereNull('archived_at')->whereNotNull('suspended_at'))
            ->exists();
    }

    /** Oublie le contexte mémorisé (changement d'organisation, déconnexion). */
    public static function forget(Request $request): void
    {
        $request->session()->forget([self::SESSION_ORGANIZATION, self::SESSION_ESTABLISHMENT]);
        Auth::user()?->forceFill(['current_establishment_id' => null])->saveQuietly();
    }
}
