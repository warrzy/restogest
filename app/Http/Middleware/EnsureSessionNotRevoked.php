<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Ferme toute session ouverte avant une révocation décidée par l'administration. */
final class EnsureSessionNotRevoked
{
    public const string SESSION_LOGGED_IN_AT = 'auth.logged_in_at';

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();
        if ($user !== null && $user->sessions_revoked_at !== null) {
            $loggedInAt = (int) $request->session()->get(self::SESSION_LOGGED_IN_AT, 0);
            if ($loggedInAt <= $user->sessions_revoked_at->getTimestamp()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('error', 'Votre session a été fermée par l\'administration. Veuillez vous reconnecter.');
            }
        }
        if ($user !== null && ! $request->session()->has(self::SESSION_LOGGED_IN_AT)) {
            $request->session()->put(self::SESSION_LOGGED_IN_AT, now()->getTimestamp());
        }

        return $next($request);
    }
}
