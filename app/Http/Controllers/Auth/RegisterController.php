<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Platform\Settings\PlatformSettings;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\InternationalPhone;
use App\Support\Reference\Reference;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Étape 1 du parcours : création du compte. */
final class RegisterController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        $invitation = $this->pendingInvitation($request);
        if ($invitation === null && ! $this->registrationOpen()) {
            return redirect()->route('login')->with('error', 'Les inscriptions sont momentanément fermées. Contactez l\'équipe NABA RESTO.');
        }

        return Inertia::render('auth/Register', [
            'invitedEmail' => $invitation?->email,
            'invitedOrganization' => $invitation?->organization->name,
            'countries' => Reference::forForms()['countries'],
        ]);
    }

    public function store(Request $request, RecordAudit $audit): RedirectResponse
    {
        if ($this->pendingInvitation($request) === null && ! $this->registrationOpen()) {
            return redirect()->route('login')->with('error', 'Les inscriptions sont momentanément fermées. Contactez l\'équipe NABA RESTO.');
        }
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
            'phone' => InternationalPhone::normalize($request->string('phone')->value()),
        ]);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', function (string $attribute, mixed $value, \Closure $fail): void {
                if (User::query()->whereRaw('lower(email) = ?', [$value])->exists()) {
                    $fail('Un compte existe déjà avec cette adresse e-mail.');
                }
            }],
            'phone' => ['required', new InternationalPhone],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::query()->create($validated);

        // Inscription depuis une invitation reçue par e-mail : l'adresse est prouvée.
        $invitation = $this->pendingInvitation($request);
        if ($invitation !== null && Str::lower($invitation->email) === $user->email) {
            $user->markEmailAsVerified();
        }

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();
        $audit->handle('auth.registered', $user);

        if ($invitation !== null) {
            return redirect()->route('invitations.show', ['token' => $request->session()->get('invitation_token')]);
        }

        return redirect()->route('onboarding.show');
    }

    private function pendingInvitation(Request $request): ?Invitation
    {
        $token = $request->session()->get('invitation_token');
        if (! is_string($token)) {
            return null;
        }

        return Invitation::query()->with('organization')->pending()->where('token_hash', Invitation::hashToken($token))->first();
    }

    /** Inscriptions libres (paramètre de la plateforme) ; une invitation reste toujours acceptable. */
    private function registrationOpen(): bool
    {
        return (bool) app(PlatformSettings::class)->get('registration', 'open', true);
    }
}
