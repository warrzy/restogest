<?php

declare(strict_types=1);

use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureSessionNotRevoked;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PlatformMaintenance;
use App\Http\Middleware\ResolveTenantContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            EnsureSessionNotRevoked::class,
            EnsureUserIsActive::class,
            PlatformMaintenance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
        $middleware->alias(['tenant' => ResolveTenantContext::class, 'platform' => EnsurePlatformAdmin::class]);
        // Le contexte tenant est résolu avant les liaisons de modèles de route.
        $middleware->prependToPriorityList(SubstituteBindings::class, ResolveTenantContext::class);
        $middleware->redirectGuestsTo(fn (Request $request): string => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || ($request->expectsJson() && ! $request->header('X-Inertia')),
        );

        // Session expirée (jeton CSRF invalide) : retour à la connexion avec un message clair.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() === 419 || $e->getPrevious() instanceof TokenMismatchException) {
                return redirect()->route('login')->with('error', 'Votre session a expiré. Veuillez vous reconnecter.');
            }

            return null;
        });
    })->create();
