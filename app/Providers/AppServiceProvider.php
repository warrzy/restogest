<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\OptionGroup;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\TaxRate;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Models\Membership;
use App\Domain\Platform\Mail\MailLogRecorder;
use App\Domain\Platform\Mail\PlatformMailConfigurator;
use App\Domain\Platform\Settings\PlatformSettings;
use App\Domain\Platform\SpaceResolver;
use App\Domain\Tenancy\TenantContext;
use App\Models\User;
use App\Support\Mail\DevMailboxTransport;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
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
        $this->app->scoped(PlatformSettings::class);
    }

    public function boot(): void
    {
        Password::defaults(function () {
            $min = 8;
            try {
                $min = max(8, (int) $this->app->make(PlatformSettings::class)->get('security', 'password_min_length', 8));
            } catch (\Throwable) {
                // base indisponible (installation) : valeur par défaut
            }

            return Password::min($min)->letters()->numbers();
        });

        $this->registerGates();
        $this->registerRouteBindings();
        $this->registerRateLimiters();
        $this->registerDevMailbox();
        $this->registerPlatformMail();

        RedirectIfAuthenticated::redirectUsing(function (Request $request): string {
            $user = $request->user();

            return $user instanceof User ? $this->app->make(SpaceResolver::class)->home($user) : route('home');
        });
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

        foreach (['product' => Product::class, 'category' => Category::class, 'taxRate' => TaxRate::class, 'optionGroup' => OptionGroup::class] as $param => $model) {
            Route::bind($param, fn (string $value) => $model::query()
                ->where('organization_id', $this->app->make(TenantContext::class)->organizationId())
                ->where('ulid', $value)
                ->firstOrFail());
        }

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
        RateLimiter::for('two-factor', fn (Request $request) => [
            Limit::perMinute(5)->by('2fa:'.($request->user()?->getAuthIdentifier() ?? $request->ip())),
        ]);
        RateLimiter::for('mail', fn (Request $request) => [
            Limit::perMinute(3)->by('mail:'.($request->user()?->getAuthIdentifier() ?? $request->ip())),
        ]);
    }

    /** SMTP administré (super admin) et journal des envois. */
    private function registerPlatformMail(): void
    {
        Event::listen(MessageSending::class, [MailLogRecorder::class, 'sending']);
        Event::listen(MessageSent::class, [MailLogRecorder::class, 'sent']);
        Event::listen(JobFailed::class, [MailLogRecorder::class, 'failed']);

        if ($this->app->environment('testing')) {
            return; // les tests appliquent la configuration explicitement
        }
        $this->app->booted(function (): void {
            try {
                $this->app->make(PlatformMailConfigurator::class)->apply();
            } catch (\Throwable $e) {
                Log::warning('Configuration SMTP de la plateforme non appliquée', ['error' => $e->getMessage()]);
            }
        });
    }

    /** Boîte aux lettres de développement (aucun envoi externe). */
    private function registerDevMailbox(): void
    {
        Mail::extend('devbox', fn () => new DevMailboxTransport);
    }
}
