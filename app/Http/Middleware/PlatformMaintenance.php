<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Platform\Settings\PlatformSettings;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mode maintenance administrable depuis le super admin (réversible).
 * Restent accessibles : connexion, double authentification, /super-admin
 * pour les administrateurs de plateforme, /health.
 */
final class PlatformMaintenance
{
    private const array ALWAYS_OPEN = ['login', 'login.store', 'logout', 'health', 'password.*', 'super-admin.2fa.*', 'verification.*'];

    public function __construct(private readonly PlatformSettings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! (bool) $this->settings->get('maintenance', 'enabled', false)) {
            return $next($request);
        }
        /** @var User|null $user */
        $user = $request->user();
        if ($request->routeIs(...self::ALWAYS_OPEN) || ($user?->isActivePlatformAdmin() === true && $request->routeIs('super-admin.*', 'spaces.*'))) {
            return $next($request);
        }

        return response()->view('errors.503', [
            'maintenanceMessage' => (string) $this->settings->get('maintenance', 'message'),
        ], 503)->header('Retry-After', '600');
    }
}
