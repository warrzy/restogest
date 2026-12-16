<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Platform\SpaceResolver;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class EmailVerificationController extends Controller
{
    public function notice(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $user->hasVerifiedEmail()
            ? redirect()->to(app(SpaceResolver::class)->home($user))
            : Inertia::render('auth/VerifyEmail', ['status' => $request->session()->get('status')]);
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->to(app(SpaceResolver::class)->home($user))->with('success', 'Votre adresse e-mail est confirmée.');
    }

    public function send(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return redirect()->to(app(SpaceResolver::class)->home($user));
        }
        $user->sendEmailVerificationNotification();

        return back()->with('success', 'Un nouveau lien de confirmation vient de vous être envoyé.');
    }
}
