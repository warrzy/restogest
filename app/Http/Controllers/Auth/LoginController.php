<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Platform\SpaceResolver;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureSessionNotRevoked;
use App\Http\Middleware\ResolveTenantContext;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

final class LoginController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('auth/Login', [
            'status' => $request->session()->get('status'),
            'canResetPassword' => true,
        ]);
    }

    public function store(LoginRequest $request, RecordAudit $audit, SpaceResolver $spaces): RedirectResponse
    {
        $user = $request->authenticate();
        $request->session()->regenerate();
        $request->session()->put(EnsureSessionNotRevoked::SESSION_LOGGED_IN_AT, now()->getTimestamp());
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        $audit->handle('auth.login', $user, $user->current_organization_id);

        $invitationToken = $request->session()->get('invitation_token');
        if (is_string($invitationToken)) {
            return redirect()->route('invitations.show', ['token' => $invitationToken]);
        }

        return redirect()->intended($spaces->home($user));
    }

    public function destroy(Request $request, RecordAudit $audit): RedirectResponse
    {
        $user = $request->user();
        if ($user !== null) {
            $audit->handle('auth.logout', $user, $user->current_organization_id);
        }
        ResolveTenantContext::forget($request);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Vous êtes déconnecté.');
    }
}
