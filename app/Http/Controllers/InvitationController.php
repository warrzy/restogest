<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Identity\Actions\AcceptInvitation;
use App\Domain\Identity\Models\Invitation;
use App\Http\Middleware\ResolveTenantContext;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Acceptation d'une invitation :
 * - par le lien reçu (jeton, public) ;
 * - depuis l'application, pour un utilisateur connecté dont l'adresse
 *   vérifiée correspond à l'invitation (notifications de la barre supérieure).
 */
final class InvitationController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $invitation = Invitation::query()->with(['organization', 'role', 'inviter'])
            ->where('token_hash', Invitation::hashToken($token))->first();

        if ($invitation !== null && $invitation->isPending()) {
            $request->session()->put('invitation_token', $token);
        }

        /** @var User|null $user */
        $user = $request->user();
        $accountExists = $invitation !== null
            && User::query()->whereRaw('lower(email) = ?', [Str::lower($invitation->email)])->exists();

        return Inertia::render('invitations/Show', [
            'token' => $token,
            'invitation' => $invitation === null ? null : [
                'organization' => $invitation->organization->name,
                'role' => $invitation->role->name,
                'inviter' => $invitation->inviter?->name,
                'email' => $invitation->email,
                'status' => $invitation->status(),
                'expires_at' => $invitation->expires_at->toIso8601String(),
            ],
            'accountExists' => $accountExists,
            'emailMatches' => $user !== null && $invitation !== null && Str::lower($user->email) === Str::lower($invitation->email),
        ]);
    }

    public function accept(Request $request, string $token, AcceptInvitation $accept): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $invitation = Invitation::query()->where('token_hash', Invitation::hashToken($token))->first();
        if ($invitation === null) {
            throw ValidationException::withMessages(['invitation' => 'Invitation introuvable.']);
        }

        return $this->finish($request, $accept, $user, $invitation);
    }

    public function acceptFromApp(Request $request, string $pendingInvitation, AcceptInvitation $accept): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->hasVerifiedEmail(), 403);
        $model = Invitation::query()->where('ulid', $pendingInvitation)
            ->whereRaw('lower(email) = ?', [Str::lower($user->email)])->firstOrFail();

        return $this->finish($request, $accept, $user, $model);
    }

    private function finish(Request $request, AcceptInvitation $accept, User $user, Invitation $invitation): RedirectResponse
    {
        $membership = $accept->handle($user, $invitation);
        $request->session()->forget('invitation_token');
        $request->session()->put(ResolveTenantContext::SESSION_ORGANIZATION, $membership->organization_id);
        $request->session()->forget(ResolveTenantContext::SESSION_ESTABLISHMENT);

        return redirect()->route('app.dashboard')->with('success', 'Bienvenue dans « '.$membership->organization->name.' ».');
    }
}
