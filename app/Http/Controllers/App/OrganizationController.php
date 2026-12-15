<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\Membership;
use App\Domain\Onboarding\OnboardingRules;
use App\Domain\Tenancy\Models\Organization;
use App\Domain\Tenancy\TenantContext;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolveTenantContext;
use App\Models\User;
use App\Rules\InternationalPhone;
use App\Support\Media\PrivateMedia;
use App\Support\Reference\Reference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class OrganizationController extends Controller
{
    public function show(TenantContext $context): Response
    {
        Gate::authorize(Permission::OrganizationView->value);
        $org = $context->organization();

        return Inertia::render('app/organization/Show', [
            'organization' => self::present($org),
            'stats' => [
                'establishments' => $org->establishments()->count(),
                'members' => Membership::query()->where('organization_id', $org->id)->active()->count(),
            ],
            'audit' => $context->can(Permission::AuditView)
                ? AuditLog::query()->with('user:id,name')->where('organization_id', $org->id)->latest('id')->limit(15)->get()
                    ->map(fn (AuditLog $log): array => [
                        'id' => $log->id,
                        'action' => $log->action,
                        'user' => $log->user?->name,
                        'at' => $log->created_at->toIso8601String(),
                    ])
                : null,
            'can' => [
                'update' => $context->can(Permission::OrganizationUpdate),
                'archive' => $context->can(Permission::OrganizationArchive),
            ],
            'options' => Reference::forForms(),
        ]);
    }

    public function update(Request $request, TenantContext $context, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize(Permission::OrganizationUpdate->value);
        $org = $context->organization();
        $request->merge(['phone' => InternationalPhone::normalize($request->string('phone')->value())]);

        $validated = $request->validate([
            ...OnboardingRules::organization(withLogo: false),
            'legal_form' => ['nullable', 'string', 'max:100'],
            'rccm' => ['nullable', 'string', 'max:100'],
            'tax_id' => ['nullable', 'string', 'max:100'],
        ]);

        $org->fill($validated)->save();
        $audit->handle('organization.updated', $request->user(), $org->id, $org, ['fields' => array_keys($org->getChanges())]);

        return back()->with('success', 'Organisation mise à jour.');
    }

    public function updateSettings(Request $request, TenantContext $context, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize(Permission::OrganizationUpdate->value);
        $org = $context->organization();

        $validated = $request->validate([
            'default_currency' => ['required', Rule::in(Reference::currencyCodes())],
            'default_timezone' => ['required', 'timezone:all'],
            'default_locale' => ['required', Rule::in(Reference::localeCodes())],
        ]);
        $org->fill($validated)->save();
        $audit->handle('organization.settings_updated', $request->user(), $org->id, $org);

        return back()->with('success', 'Paramètres enregistrés.');
    }

    public function settings(TenantContext $context): Response
    {
        Gate::authorize(Permission::OrganizationView->value);

        return Inertia::render('app/organization/Settings', [
            'settings' => [
                'default_currency' => $context->organization()->default_currency,
                'default_timezone' => $context->organization()->default_timezone,
                'default_locale' => $context->organization()->default_locale,
            ],
            'canUpdate' => $context->can(Permission::OrganizationUpdate),
            'options' => Reference::forForms(),
        ]);
    }

    public function updateLogo(Request $request, TenantContext $context): RedirectResponse
    {
        Gate::authorize(Permission::OrganizationUpdate->value);
        $request->validate(['logo' => ['required', ...PrivateMedia::IMAGE_RULES]]);
        $org = $context->organization();
        $file = $request->file('logo');
        abort_unless($file instanceof UploadedFile, 422);

        $org->forceFill(['logo_path' => PrivateMedia::store($file, "organizations/{$org->ulid}", $org->logo_path)])->save();

        return back()->with('success', 'Logo mis à jour.');
    }

    public function destroyLogo(TenantContext $context): RedirectResponse
    {
        Gate::authorize(Permission::OrganizationUpdate->value);
        $org = $context->organization();
        PrivateMedia::delete($org->logo_path);
        $org->forceFill(['logo_path' => null])->save();

        return back()->with('success', 'Logo supprimé.');
    }

    /** Logo servi uniquement aux membres actifs de l'organisation. */
    public function logo(Request $request, Organization $organization): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $isMember = Membership::query()->active()->where('user_id', $user->id)->where('organization_id', $organization->id)->exists();
        abort_unless($isMember, 404);

        return PrivateMedia::response($organization->logo_path);
    }

    /** Archivage contrôlé : propriétaire uniquement, confirmation par saisie du nom. */
    public function archive(Request $request, TenantContext $context, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize(Permission::OrganizationArchive->value);
        $org = $context->organization();
        $request->validate([
            'confirmation' => ['required', 'string', function (string $attribute, mixed $value, \Closure $fail) use ($org): void {
                if (mb_strtolower(trim((string) $value)) !== mb_strtolower($org->name)) {
                    $fail("Saisissez exactement le nom de l'organisation pour confirmer.");
                }
            }],
        ]);

        $org->forceFill(['archived_at' => now()])->save();
        $audit->handle('organization.archived', $request->user(), $org->id, $org);
        ResolveTenantContext::forget($request);

        return redirect()->route('app.dashboard')->with('success', "L'organisation « {$org->name} » a été archivée.");
    }

    /** @return array<string, mixed> */
    public static function present(Organization $org): array
    {
        return [
            'ulid' => $org->ulid,
            'name' => $org->name,
            'legal_name' => $org->legal_name,
            'legal_form' => $org->legal_form,
            'rccm' => $org->rccm,
            'tax_id' => $org->tax_id,
            'country_code' => $org->country_code,
            'country' => Reference::countryName($org->country_code),
            'city' => $org->city,
            'address' => $org->address,
            'phone' => $org->phone,
            'email' => $org->email,
            'logo_url' => $org->logo_path !== null ? route('media.organization-logo', ['organization' => $org->ulid, 'v' => md5($org->logo_path)]) : null,
            'created_at' => $org->created_at->toIso8601String(),
        ];
    }
}
