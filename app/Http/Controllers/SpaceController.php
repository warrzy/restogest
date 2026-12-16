<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Identity\Models\Membership;
use App\Domain\Platform\SpaceResolver;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class SpaceController extends Controller
{
    /** Choix de l'espace pour les utilisateurs ayant plusieurs responsabilités. */
    public function index(Request $request, SpaceResolver $resolver): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $spaces = $resolver->spaces($user);
        if (count($spaces) === 1) {
            return redirect()->to($spaces[0]['url']);
        }
        if ($spaces === []) {
            return redirect()->route('onboarding.show');
        }

        return Inertia::render('Spaces', ['spaces' => $spaces]);
    }

    /** Organisation suspendue : explication, sans accès aux données. */
    public function suspended(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $organizations = Membership::query()->with('organization:id,name,suspended_at,suspension_reason')
            ->where('user_id', $user->id)->active()
            ->whereHas('organization', fn ($q) => $q->whereNotNull('suspended_at')->whereNull('archived_at'))
            ->get()->map(fn (Membership $m): array => ['name' => $m->organization->name, 'since' => $m->organization->suspended_at?->toIso8601String()])->all();
        if ($organizations === []) {
            return redirect()->route('app.dashboard');
        }

        return Inertia::render('AccountSuspended', ['organizations' => $organizations]);
    }
}
