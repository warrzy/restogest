<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Models\Membership;
use App\Domain\Tenancy\TenantContext;
use App\Models\User;
use App\Support\Mail\DevMailboxTransport;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Un contexte par requête (et par job) : jamais partagé entre organisations.
        $this->app->scoped(TenantContext::class);
    }

    public function boot(): void
    {
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        $this->registerGates();
        $this->registerRouteBindings();
        $this->registerRateLimiters();
        $this->registerDevMailbox();

        RedirectIfAuthenticated::redirectUsing(fn (): string => route('app.dashboard'));
    }

    /** Chaque permission devient une capacité Gate évaluée dans le contexte tenant. */
    private function registerGates(): void
    {
        foreach (Permission::cases() as $permission) {
            Gate::define(
                $permission->value,
                fn (User $user): bool => $this->app->make(TenantContext::class)->isResolved()
                    && $this->app->make(TenantContext::class)->user()->is($user)
                    && $this->app->make(TenantContext::class)->can($permission),
            );
        }
    }

    /**
     * Liaisons de route restreintes au contexte : un identifiant d'une autre
     * organisation (ou d'un établissement non affecté) donne une 404.
     */
    private function registerRouteBindings(): void
    {
        Route::bind('establishment', function (string $value) {
            return $this->app->make(TenantContext::class)->establishmentsQuery()->where('ulid', $value)->firstOrFail();
        });

        Route::bind('membership', function (string $value) {
            return Membership::query()
                ->with(['role', 'user'])
                ->where('organization_id', $this->app->make(TenantContext::class)->organizationId())
                ->where('ulid', $value)
                ->firstOrFail();
        });

        Route::bind('invitation', function (string $value) {
            return Invitation::query()
                ->where('organization_id', $this->app->make(TenantContext::class)->organizationId())
                ->where('ulid', $value)
                ->firstOrFail();
        });
    }

    private function registerRateLimiters(): void
    {
        RateLimiter::for('auth', fn (Request $request) => [
            Limit::perMinute((int) config('restogest.auth_rate_limit'))->by('auth-ip:'.$request->ip()),
        ]);
        RateLimiter::for('mail', fn (Request $request) => [
            Limit::perMinute(3)->by('mail:'.($request->user()?->getAuthIdentifier() ?? $request->ip())),
        ]);
    }

    /** Boîte aux lettres de développement (aucun envoi externe). */
    private function registerDevMailbox(): void
    {
        Mail::extend('devbox', fn () => new DevMailboxTransport);
    }
}
