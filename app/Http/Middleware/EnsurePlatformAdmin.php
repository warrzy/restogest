<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Platform\TwoFactorAuthentication;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Espace /super-admin : administrateur de plateforme actif, e-mail vérifié et
 * double authentification validée dans la session (obligatoire).
 * Paramètre « setup » : seules les étapes d'activation/challenge 2FA.
 */
final class EnsurePlatformAdmin
{
    public function __construct(private readonly TwoFactorAuthentication $twoFactor) {}

    public function handle(Request $request, Closure $next, string $stage = 'full'): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_if($user === null || ! $user->isActivePlatformAdmin(), 403, 'Espace réservé aux administrateurs de la plateforme.');

        if ($user->email_verified_at === null) {
            return redirect()->route('verification.notice');
        }
        if ($stage === 'setup') {
            return $next($request);
        }
        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('super-admin.2fa.setup');
        }
        if (! $this->twoFactor->passed($request)) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('super-admin.2fa.challenge');
        }

        return $next($request);
    }
}
