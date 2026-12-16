<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Domain\Platform\TwoFactorAuthentication;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Security\Totp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class TwoFactorController extends Controller
{
    public function __construct(private readonly TwoFactorAuthentication $twoFactor) {}

    public function setup(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('super-admin.2fa.challenge');
        }
        $secret = $user->two_factor_secret ?? $this->twoFactor->begin($user);

        return Inertia::render('super-admin/auth/TwoFactorSetup', [
            'secret' => trim(chunk_split($secret, 4, ' ')),
            'uri' => Totp::uri($secret, $user->email),
            'recoveryCodes' => $request->session()->get('recovery_codes'),
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:12']]);
        /** @var User $user */
        $user = $request->user();
        $codes = $this->twoFactor->confirm($user, (string) $request->input('code'), $request);
        if ($codes === null) {
            return back()->withErrors(['code' => 'Code incorrect. Vérifiez l\'heure de votre téléphone et saisissez le code affiché.']);
        }

        return redirect()->route('super-admin.2fa.recovery')->with('recovery_codes', $codes);
    }

    public function recovery(Request $request): Response|RedirectResponse
    {
        $codes = $request->session()->get('recovery_codes');
        if (! is_array($codes)) {
            return redirect()->route('super-admin.dashboard');
        }

        return Inertia::render('super-admin/auth/RecoveryCodes', ['codes' => $codes]);
    }

    public function challenge(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('super-admin.2fa.setup');
        }
        if ($this->twoFactor->passed($request)) {
            return redirect()->route('super-admin.dashboard');
        }

        return Inertia::render('super-admin/auth/TwoFactorChallenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        /** @var User $user */
        $user = $request->user();
        if (! $this->twoFactor->challenge($user, (string) $request->input('code'), $request)) {
            return back()->withErrors(['code' => 'Code incorrect ou déjà utilisé.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('super-admin.dashboard'));
    }

    public function regenerate(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return redirect()->route('super-admin.2fa.recovery')->with('recovery_codes', $this->twoFactor->regenerateRecoveryCodes($user));
    }
}
