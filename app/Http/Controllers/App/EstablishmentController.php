<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Billing\QuotaGuard;
use App\Domain\Identity\AccessRules;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\Membership;
use App\Domain\Onboarding\OnboardingRules;
use App\Domain\Tenancy\Enums\EstablishmentType;
use App\Domain\Tenancy\Models\ClosureDay;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\Models\OpeningHour;
use App\Domain\Tenancy\TenantContext;
use App\Http\Controllers\Controller;
use App\Rules\InternationalPhone;
use App\Support\Reference\Reference;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Module Établissements. Toutes les requêtes passent par le contexte tenant :
 * l'utilisateur ne voit et ne modifie que les établissements accessibles.
 */
final class EstablishmentController extends Controller
{
    public function index(Request $request, TenantContext $context): Response
    {
        Gate::authorize(Permission::EstablishmentView->value);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'type' => ['nullable', Rule::enum(EstablishmentType::class)],
        ]);

        $query = $context->establishmentsQuery()->withCount('assignedMemberships')->orderBy('name');
        if (($filters['q'] ?? '') !== '') {
            $term = '%'.str_replace(['%', '_'], ['\%', '\_'], mb_strtolower((string) $filters['q'])).'%';
            $query->where(fn ($q) => $q->whereRaw('lower(name) like ?', [$term])->orWhereRaw('lower(city) like ?', [$term]));
        }
        if (isset($filters['status'])) {
            $query->where('is_active', $filters['status'] === 'active');
        }
        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        return Inertia::render('app/establishments/Index', [
            'establishments' => $query->get()->map(fn (Establishment $e): array => [
                'ulid' => $e->ulid,
                'name' => $e->name,
                'type' => $e->type->label(),
                'city' => $e->city,
                'country' => Reference::countryName($e->country_code),
                'currency' => $e->currency,
                'is_active' => $e->is_active,
                'services' => $e->serviceLabels(),
                'is_current' => $context->establishment()?->id === $e->id,
            ]),
            'filters' => ['q' => $filters['q'] ?? '', 'status' => $filters['status'] ?? '', 'type' => $filters['type'] ?? ''],
            'types' => EstablishmentType::options(),
            'can' => ['create' => $context->can(Permission::EstablishmentCreate)],
        ]);
    }

    public function create(TenantContext $context): Response
    {
        Gate::authorize(Permission::EstablishmentCreate->value);
        $org = $context->organization();

        return Inertia::render('app/establishments/Form', [
            'establishment' => [
                'name' => '', 'type' => 'restaurant', 'address' => '', 'city' => $org->city,
                'country_code' => $org->country_code, 'currency' => $org->default_currency,
                'timezone' => $org->default_timezone, 'locale' => $org->default_locale, 'phone' => '',
                'offers_dine_in' => true, 'offers_takeaway' => false, 'offers_delivery' => false,
                'uses_table_management' => false, 'uses_inventory' => false, 'price_display' => 'ttc',
            ],
            'options' => [...Reference::forForms(), 'establishmentTypes' => EstablishmentType::options()],
        ]);
    }

    public function store(Request $request, TenantContext $context, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize(Permission::EstablishmentCreate->value);
        $validated = $this->validateEstablishment($request, $context);
        app(QuotaGuard::class)->ensureCanAdd($context->organization(), 'establishments', 1, 'name');

        $establishment = new Establishment($validated);
        $establishment->organization_id = $context->organizationId();
        $establishment->save();
        $audit->handle('establishment.created', $request->user(), $context->organizationId(), $establishment, [], $establishment->id);

        return redirect()->route('app.establishments.show', $establishment)->with('success', "Établissement « {$establishment->name} » créé.");
    }

    public function show(Establishment $establishment, TenantContext $context, AccessRules $rules): Response
    {
        Gate::authorize(Permission::EstablishmentView->value);
        $establishment->load(['openingHours', 'closureDays']);

        $assigned = Membership::query()
            ->with(['user:id,ulid,name,email', 'role'])
            ->where('organization_id', $context->organizationId())
            ->active()
            ->where(fn ($q) => $q->where('all_establishments', true)
                ->orWhereHas('role', fn ($r) => $r->where('scope', 'organization'))
                ->orWhereHas('establishments', fn ($e) => $e->whereKey($establishment->id)))
            ->get();

        $canManageAssignments = $context->can(Permission::EmployeeUpdate);
        $assignable = $canManageAssignments
            ? Membership::query()->with(['user:id,name,email', 'role'])
                ->where('organization_id', $context->organizationId())
                ->active()
                ->where('all_establishments', false)
                ->whereHas('role', fn ($r) => $r->where('scope', 'establishment'))
                ->whereDoesntHave('establishments', fn ($e) => $e->whereKey($establishment->id))
                ->get()
                ->filter(fn (Membership $m): bool => $rules->canManage($m))
                ->values()
            : collect();

        return Inertia::render('app/establishments/Show', [
            'establishment' => [
                ...$this->present($establishment),
                'opening_hours' => $establishment->openingHours->map(fn (OpeningHour $h): array => [
                    'weekday' => $h->weekday, 'opens_at' => substr($h->opens_at, 0, 5), 'closes_at' => substr($h->closes_at, 0, 5),
                ]),
                'closure_days' => $establishment->closureDays->map(fn (ClosureDay $d): array => [
                    'id' => $d->id, 'date' => $d->date->toDateString(), 'reason' => $d->reason,
                ]),
            ],
            'members' => $assigned->map(fn (Membership $m): array => [
                'ulid' => $m->ulid,
                'name' => $m->user->name,
                'email' => $m->user->email,
                'role' => $m->role->name,
                'via' => $m->coversAllEstablishments() ? 'organization' : 'assignment',
                'can_unassign' => $canManageAssignments && ! $m->coversAllEstablishments() && $rules->canManage($m),
            ]),
            'assignable' => $assignable->map(fn (Membership $m): array => [
                'ulid' => $m->ulid, 'label' => "{$m->user->name} — {$m->role->name}",
            ]),
            'can' => [
                'update' => $context->can(Permission::EstablishmentUpdate),
                'toggle' => $context->can(Permission::EstablishmentArchive),
                'assign' => $canManageAssignments,
            ],
        ]);
    }

    public function edit(Establishment $establishment): Response
    {
        Gate::authorize(Permission::EstablishmentUpdate->value);

        return Inertia::render('app/establishments/Form', [
            'establishment' => [...$this->present($establishment), 'type' => $establishment->type->value],
            'options' => [...Reference::forForms(), 'establishmentTypes' => EstablishmentType::options()],
        ]);
    }

    public function update(Request $request, Establishment $establishment, TenantContext $context, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize(Permission::EstablishmentUpdate->value);
        $establishment->fill($this->validateEstablishment($request, $context, $establishment))->save();
        $audit->handle('establishment.updated', $request->user(), $context->organizationId(), $establishment, ['fields' => array_keys($establishment->getChanges())], $establishment->id);

        return redirect()->route('app.establishments.show', $establishment)->with('success', 'Établissement mis à jour.');
    }

    public function toggle(Request $request, Establishment $establishment, TenantContext $context, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize(Permission::EstablishmentArchive->value);
        $activate = ! $establishment->is_active;

        if (! $activate && $context->establishmentsQuery()->where('is_active', true)->count() <= 1 && $context->coversAllEstablishments()) {
            throw ValidationException::withMessages(['establishment' => 'Impossible de désactiver le dernier établissement actif.']);
        }

        $establishment->forceFill(['is_active' => $activate])->save();
        $audit->handle($activate ? 'establishment.activated' : 'establishment.deactivated', $request->user(), $context->organizationId(), $establishment, [], $establishment->id);

        return back()->with('success', $activate ? 'Établissement activé.' : 'Établissement désactivé.');
    }

    public function updateHours(Request $request, Establishment $establishment, TenantContext $context, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize(Permission::EstablishmentUpdate->value);
        $validated = $request->validate([
            'hours' => ['present', 'array', 'max:28'],
            'hours.*.weekday' => ['required', 'integer', 'between:1,7'],
            'hours.*.opens_at' => ['required', 'date_format:H:i'],
            'hours.*.closes_at' => ['required', 'date_format:H:i', 'different:hours.*.opens_at'],
        ], [], ['hours.*.opens_at' => "heure d'ouverture", 'hours.*.closes_at' => 'heure de fermeture']);

        DB::transaction(function () use ($establishment, $validated): void {
            $establishment->openingHours()->delete();
            foreach ($validated['hours'] as $slot) {
                $hour = new OpeningHour($slot);
                $hour->organization_id = $establishment->organization_id;
                $hour->establishment_id = $establishment->id;
                $hour->save();
            }
        });
        $audit->handle('establishment.hours_updated', $request->user(), $context->organizationId(), $establishment, [], $establishment->id);

        return back()->with('success', "Horaires d'ouverture enregistrés.");
    }

    public function storeClosure(Request $request, Establishment $establishment): RedirectResponse
    {
        Gate::authorize(Permission::EstablishmentUpdate->value);
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today',
                Rule::unique('closure_days', 'date')->where('establishment_id', $establishment->id)],
            'reason' => ['nullable', 'string', 'max:150'],
        ], ['date.unique' => 'Ce jour de fermeture est déjà enregistré.']);

        $closure = new ClosureDay($validated);
        $closure->organization_id = $establishment->organization_id;
        $closure->establishment_id = $establishment->id;
        $closure->save();

        return back()->with('success', 'Jour de fermeture ajouté.');
    }

    public function destroyClosure(Establishment $establishment, int $closure): RedirectResponse
    {
        Gate::authorize(Permission::EstablishmentUpdate->value);
        ClosureDay::query()->where('establishment_id', $establishment->id)->whereKey($closure)->firstOrFail()->delete();

        return back()->with('success', 'Jour de fermeture supprimé.');
    }

    public function assign(Request $request, Establishment $establishment, TenantContext $context, AccessRules $rules, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize(Permission::EmployeeUpdate->value);
        $request->validate(['membership' => ['required', 'string']]);
        $membership = Membership::query()->with('role')
            ->where('organization_id', $context->organizationId())
            ->where('ulid', $request->string('membership')->value())
            ->firstOrFail();
        abort_unless($rules->canManage($membership) && ! $membership->coversAllEstablishments(), 403);

        $membership->establishments()->syncWithoutDetaching([$establishment->id => ['organization_id' => $establishment->organization_id]]);
        $audit->handle('membership.assigned', $request->user(), $context->organizationId(), $membership, ['establishment' => $establishment->ulid], $establishment->id);

        return back()->with('success', 'Collaborateur affecté.');
    }

    public function unassign(Request $request, Establishment $establishment, Membership $membership, TenantContext $context, AccessRules $rules, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize(Permission::EmployeeUpdate->value);
        abort_unless($rules->canManage($membership), 403);

        $membership->establishments()->detach($establishment->id);
        $audit->handle('membership.unassigned', $request->user(), $context->organizationId(), $membership, ['establishment' => $establishment->ulid], $establishment->id);

        return back()->with('success', 'Affectation retirée.');
    }

    /** @return array<string, mixed> */
    private function validateEstablishment(Request $request, TenantContext $context, ?Establishment $current = null): array
    {
        $request->merge(['phone' => InternationalPhone::normalize($request->string('phone')->value())]);
        $rules = [
            ...OnboardingRules::establishment(),
            ...OnboardingRules::configuration(),
            'phone' => ['nullable', new InternationalPhone],
        ];
        $rules['name'][] = function (string $attribute, mixed $value, \Closure $fail) use ($context, $current): void {
            $exists = Establishment::query()
                ->where('organization_id', $context->organizationId())
                ->whereRaw('lower(name) = ?', [mb_strtolower((string) $value)])
                ->when($current !== null, fn ($q) => $q->whereKeyNot($current?->id))
                ->exists();
            if ($exists) {
                $fail('Un établissement porte déjà ce nom dans votre organisation.');
            }
        };

        return $request->validate($rules);
    }

    /** @return array<string, mixed> */
    private function present(Establishment $e): array
    {
        return [
            'ulid' => $e->ulid,
            'name' => $e->name,
            'type' => $e->type->value,
            'type_label' => $e->type->label(),
            'address' => $e->address,
            'city' => $e->city,
            'country_code' => $e->country_code,
            'country' => Reference::countryName($e->country_code),
            'currency' => $e->currency,
            'timezone' => $e->timezone,
            'locale' => $e->locale,
            'phone' => $e->phone,
            'offers_dine_in' => $e->offers_dine_in,
            'offers_takeaway' => $e->offers_takeaway,
            'offers_delivery' => $e->offers_delivery,
            'uses_table_management' => $e->uses_table_management,
            'uses_inventory' => $e->uses_inventory,
            'price_display' => $e->price_display,
            'is_active' => $e->is_active,
            'services' => $e->serviceLabels(),
        ];
    }
}
