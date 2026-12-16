<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Identity\Models\Membership;
use App\Domain\Onboarding\Models\OnboardingDraft;
use App\Domain\Onboarding\OnboardingRules;
use App\Domain\Platform\Notifications\WelcomeNotification;
use App\Domain\Tenancy\Actions\CreateOrganization;
use App\Domain\Tenancy\Enums\EstablishmentType;
use App\Http\Middleware\ResolveTenantContext;
use App\Models\User;
use App\Rules\InternationalPhone;
use App\Support\Media\PrivateMedia;
use App\Support\Reference\Reference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Parcours d'onboarding (étapes 2 à 5 ; l'étape 1 est l'inscription).
 * Chaque étape est enregistrée dans un brouillon : un parcours interrompu
 * reprend à l'étape atteinte. La finalisation est idempotente.
 */
final class OnboardingController extends Controller
{
    public const int FIRST_STEP = 2;

    public const int LAST_STEP = 5;

    public function show(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $draft = $this->openDraft($user);
        $hasOrganization = Membership::query()->where('user_id', $user->id)->active()->exists();

        if ($draft === null) {
            if ($hasOrganization && ! $request->boolean('nouvelle')) {
                return redirect()->route('app.dashboard');
            }
            $draft = $this->startDraft($user);
        }

        $requested = (int) $request->query('etape', (string) $draft->step);
        $step = max(self::FIRST_STEP, min($requested, $draft->step, self::LAST_STEP));
        $data = $draft->data;

        return Inertia::render('onboarding/Wizard', [
            'step' => $step,
            'reachedStep' => $draft->step,
            'mode' => $data['mode'] ?? 'first',
            'data' => [
                'organization' => array_diff_key((array) ($data['organization'] ?? []), ['logo_path' => true]),
                'hasLogo' => isset($data['organization']['logo_path']),
                'establishment' => (array) ($data['establishment'] ?? []),
                'configuration' => (array) ($data['configuration'] ?? []),
            ],
            'submissionId' => $draft->id.'-'.$draft->created_at?->timestamp,
            'options' => [...Reference::forForms(), 'establishmentTypes' => EstablishmentType::options()],
        ]);
    }

    public function saveStep(Request $request, int $step): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $draft = $this->openDraft($user);
        if ($draft === null && $step === self::FIRST_STEP) {
            $draft = $this->startDraft($user);
        }
        abort_if($draft === null || $step < self::FIRST_STEP || $step > 4 || $step > $draft->step, 404);

        $data = $draft->data;
        switch ($step) {
            case 2:
                $request->merge(['phone' => InternationalPhone::normalize($request->string('phone')->value())]);
                $validated = $request->validate(OnboardingRules::organization());
                $logoPath = $data['organization']['logo_path'] ?? null;
                $logo = $request->file('logo');
                if ($logo instanceof UploadedFile) {
                    $logoPath = PrivateMedia::store($logo, "onboarding/{$user->ulid}", is_string($logoPath) ? $logoPath : null);
                }
                unset($validated['logo']);
                $data['organization'] = [...$validated, 'logo_path' => $logoPath];
                // Pré-remplissage de l'établissement depuis l'organisation.
                $data['establishment'] = [
                    'country_code' => $validated['country_code'],
                    'city' => $validated['city'],
                    'address' => $validated['address'],
                    ...(array) ($data['establishment'] ?? []),
                ];
                break;
            case 3:
                $data['establishment'] = $request->validate(OnboardingRules::establishment());
                break;
            case 4:
                $data['configuration'] = $request->validate(OnboardingRules::configuration());
                break;
        }

        $draft->forceFill(['data' => $data, 'step' => max($draft->step, $step + 1)])->save();

        return redirect()->route('onboarding.show', ['etape' => $step + 1]);
    }

    /**
     * Finalisation transactionnelle et idempotente : le brouillon est verrouillé
     * (SELECT … FOR UPDATE) ; une seconde soumission (double clic, renvoi)
     * retrouve l'organisation déjà créée.
     */
    public function complete(Request $request, CreateOrganization $createOrganization): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $organizationId = DB::transaction(function () use ($user, $createOrganization): ?int {
            $draft = OnboardingDraft::query()->where('user_id', $user->id)->latest('id')->lockForUpdate()->first();
            if ($draft === null) {
                return null;
            }
            if ($draft->completed_at !== null) {
                return $draft->organization_id;
            }

            $data = $draft->data;
            validator((array) ($data['organization'] ?? []), OnboardingRules::organization(withLogo: false))->validate();
            validator((array) ($data['establishment'] ?? []), OnboardingRules::establishment())->validate();
            validator((array) ($data['configuration'] ?? []), OnboardingRules::configuration())->validate();

            $logoPath = $data['organization']['logo_path'] ?? null;
            [$organization] = $createOrganization->handle(
                $user,
                (array) $data['organization'],
                (array) $data['establishment'],
                (array) $data['configuration'],
                is_string($logoPath) ? $logoPath : null,
            );

            $draft->forceFill(['completed_at' => now(), 'organization_id' => $organization->id, 'step' => self::LAST_STEP])->save();
            $user->notify(new WelcomeNotification($organization->name));

            return $organization->id;
        });

        if ($organizationId === null) {
            return redirect()->route('onboarding.show');
        }

        $request->session()->put(ResolveTenantContext::SESSION_ORGANIZATION, $organizationId);
        $request->session()->forget(ResolveTenantContext::SESSION_ESTABLISHMENT);

        return redirect()->route('app.dashboard')->with('success', 'Votre organisation est prête. Bienvenue sur NABA RESTO !');
    }

    public function cancel(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $draft = $this->openDraft($user);
        if ($draft !== null && ($draft->data['mode'] ?? 'first') === 'additional') {
            $logo = $draft->data['organization']['logo_path'] ?? null;
            PrivateMedia::delete(is_string($logo) ? $logo : null);
            $draft->delete();
        }

        return redirect()->route('app.dashboard');
    }

    private function startDraft(User $user): OnboardingDraft
    {
        $hasOrganization = Membership::query()->where('user_id', $user->id)->active()->exists();

        return OnboardingDraft::query()->create([
            'user_id' => $user->id,
            'step' => self::FIRST_STEP,
            'data' => ['mode' => $hasOrganization ? 'additional' : 'first'],
        ]);
    }

    private function openDraft(User $user): ?OnboardingDraft
    {
        return OnboardingDraft::query()->where('user_id', $user->id)->whereNull('completed_at')->first();
    }
}
