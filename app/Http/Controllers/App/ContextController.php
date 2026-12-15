<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Domain\Identity\Models\Membership;
use App\Domain\Tenancy\TenantContext;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolveTenantContext;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Changement d'organisation ou d'établissement actif (toujours revérifié). */
final class ContextController extends Controller
{
    public function organization(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $request->validate(['organization' => ['required', 'string']]);

        $membership = Membership::query()
            ->where('user_id', $user->id)
            ->active()
            ->whereHas('organization', fn ($q) => $q->whereNull('archived_at')->where('ulid', $request->string('organization')->value()))
            ->first();
        abort_if($membership === null, 404);

        $request->session()->put(ResolveTenantContext::SESSION_ORGANIZATION, $membership->organization_id);
        $request->session()->forget(ResolveTenantContext::SESSION_ESTABLISHMENT);
        $user->forceFill(['current_organization_id' => $membership->organization_id, 'current_establishment_id' => null])->save();

        return redirect()->route('app.dashboard')->with('success', 'Organisation active : '.$membership->organization->name.'.');
    }

    public function establishment(Request $request, TenantContext $context): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $request->validate(['establishment' => ['required', 'string']]);

        $establishment = $context->establishmentsQuery()
            ->where('is_active', true)
            ->where('ulid', $request->string('establishment')->value())
            ->first();
        abort_if($establishment === null, 404);

        $request->session()->put(ResolveTenantContext::SESSION_ESTABLISHMENT, $establishment->id);
        $user->forceFill(['current_establishment_id' => $establishment->id])->save();

        return back()->with('success', 'Établissement actif : '.$establishment->name.'.');
    }
}
