<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\Models\AuditLog;
use App\Domain\Billing\Enums\BillingCycle;
use App\Domain\Billing\Enums\PlanFeature;
use App\Domain\Billing\Models\Plan;
use App\Domain\Billing\Models\Subscription;
use App\Domain\Billing\OrganizationRecipients;
use App\Domain\Billing\QuotaGuard;
use App\Domain\Billing\SubscriptionManager;
use App\Domain\Identity\Models\Membership;
use App\Domain\Integrations\IntegrationManager;
use App\Domain\Integrations\Models\OrganizationIntegration;
use App\Domain\Platform\ActivityLabels;
use App\Domain\Platform\Models\SupportAccessGrant;
use App\Domain\Platform\Notifications\OrganizationStatusNotification;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class OrganizationController extends Controller
{
    public const array TABS = ['general', 'etablissements', 'utilisateurs', 'abonnement', 'facturation', 'modules', 'integrations', 'historique'];

    public function index(Request $request): Response
    {
        $filters = $request->only(['q', 'status', 'plan', 'country', 'subscription', 'sort']);
        $organizations = $this->query($filters)
            ->withCount(['establishments', 'memberships' => fn ($q) => $q->active()])
            ->with(['subscriptions' => fn ($q) => $q->current()->latest('id')])
            ->paginate(20)->withQueryString()
            ->through(fn (Organization $o): array => $this->row($o));

        return Inertia::render('super-admin/organizations/Index', [
            'organizations' => $organizations,
            'filters' => $filters,
            'plans' => Plan::query()->ordered()->get(['code', 'name']),
            'countries' => Organization::query()->distinct()->orderBy('country_code')->pluck('country_code'),
        ]);
    }

    public function export(Request $request, RecordAudit $audit): StreamedResponse
    {
        $filters = $request->only(['q', 'status', 'plan', 'country', 'subscription', 'sort']);
        $audit->handle('organization.exported', $request->user(), null, null, ['filters' => $filters]);

        return response()->streamDownload(function () use ($filters): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }
            fwrite($out, "\u{FEFF}");
            fputcsv($out, ['Identifiant', 'Nom', 'Raison sociale', 'Pays', 'Ville', 'E-mail', 'Téléphone', 'Statut', 'Offre', 'Abonnement', 'Établissements', 'Utilisateurs', 'Créée le'], ';');
            $this->query($filters)->withCount(['establishments', 'memberships' => fn ($q) => $q->active()])
                ->with(['subscriptions' => fn ($q) => $q->current()->latest('id')])
                ->chunk(200, function ($chunk) use ($out): void {
                    foreach ($chunk as $o) {
                        $row = $this->row($o);
                        fputcsv($out, [$o->ulid, $o->name, $o->legal_name, $o->country_code, $o->city, $o->email, $o->phone,
                            $row['status_label'], $row['plan'], $row['subscription_label'], $o->establishments_count, $o->memberships_count, $o->created_at->format('Y-m-d')], ';');
                    }
                });
            fclose($out);
        }, 'organisations-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Request $request, Organization $organization, SubscriptionManager $subscriptions, QuotaGuard $quotas, IntegrationManager $integrations): Response
    {
        $tab = in_array($request->query('onglet'), self::TABS, true) ? (string) $request->query('onglet') : 'general';
        /** @var User $admin */
        $admin = $request->user();
        $grant = SupportAccessGrant::query()->where('organization_id', $organization->id)->where('user_id', $admin->id)->valid()->latest('id')->first();
        if ($grant !== null && in_array($tab, ['etablissements', 'utilisateurs'], true)) {
            app(RecordAudit::class)->handle('support.access_viewed', $admin, $organization->id, $organization, ['tab' => $tab, 'grant' => $grant->ulid]);
        }
        $subscription = $subscriptions->current($organization);

        return Inertia::render('super-admin/organizations/Show', [
            'tab' => $tab,
            'organization' => [
                ...$this->row($organization->loadCount(['establishments', 'memberships' => fn ($q) => $q->active()])->load(['subscriptions' => fn ($q) => $q->current()->latest('id')])),
                'legal_name' => $organization->legal_name,
                'legal_form' => $organization->legal_form,
                'rccm' => $organization->rccm,
                'tax_id' => $organization->tax_id,
                'address' => $organization->address,
                'phone' => $organization->phone,
                'email' => $organization->email,
                'currency' => $organization->default_currency,
                'timezone' => $organization->default_timezone,
                'suspension_reason' => $organization->suspension_reason,
                'archived' => $organization->archived_at !== null,
            ],
            'quotas' => array_map(fn (string $k, array $q): array => ['key' => $k, ...$q], array_keys($s = $quotas->summary($organization)), $s),
            'supportAccess' => $grant === null ? null : ['ulid' => $grant->ulid, 'expires_at' => $grant->expires_at->toIso8601String(), 'reason' => $grant->reason],
            'establishments' => $tab === 'etablissements' || $tab === 'general' ? Establishment::query()->where('organization_id', $organization->id)
                ->with($grant !== null ? ['openingHours'] : [])
                ->orderBy('name')->get()->map(fn (Establishment $e): array => [
                    'ulid' => $e->ulid, 'name' => $e->name, 'type' => $e->type->label(), 'city' => $e->city, 'country' => $e->country_code, 'active' => $e->is_active,
                    'hours' => $grant !== null ? $e->openingHours->map(fn ($h): array => ['day' => $h->weekday, 'opens' => $h->opens_at, 'closes' => $h->closes_at])->all() : null,
                ])->all() : [],
            'members' => $tab === 'utilisateurs' ? Membership::query()->with(['user:id,ulid,name,email,deactivated_at,last_login_at', 'role:id,name'])
                ->where('organization_id', $organization->id)->orderBy('created_at')->get()
                ->map(fn (Membership $m): array => [
                    'user_ulid' => $m->user->ulid, 'name' => $m->user->name, 'email' => $m->user->email, 'role' => $m->role->name,
                    'active' => $m->deactivated_at === null && $m->user->deactivated_at === null,
                    'last_login_at' => $m->user->last_login_at?->toIso8601String(),
                ])->all() : [],
            'subscription' => $subscription === null ? null : SubscriptionController::present($subscription),
            'subscriptionHistory' => $tab === 'abonnement' ? Subscription::query()->where('organization_id', $organization->id)->latest('id')->get()
                ->map(fn (Subscription $s): array => SubscriptionController::present($s))->all() : [],
            'events' => $tab === 'abonnement' && $subscription !== null ? SubscriptionController::events($subscription) : [],
            'plans' => Plan::query()->where('is_active', true)->ordered()->get()->map(fn (Plan $p): array => ['ulid' => $p->ulid, 'name' => $p->name, 'monthly' => $p->price_monthly_minor !== null, 'yearly' => $p->price_yearly_minor !== null, 'trial_days' => $p->trial_days])->all(),
            'cycles' => array_map(fn (BillingCycle $c): array => ['value' => $c->value, 'label' => $c->label()], BillingCycle::cases()),
            'features' => PlanFeature::options(),
            'integrations' => $tab === 'integrations' ? $this->integrations($organization, $integrations) : [],
            'history' => $tab === 'historique' ? AuditLog::query()->with('user:id,name')->where('organization_id', $organization->id)->latest('id')->limit(100)->get()
                ->map(fn (AuditLog $l): array => ['id' => $l->id, 'label' => ActivityLabels::label($l->action), 'action' => $l->action, 'user' => $l->user?->name, 'at' => $l->created_at->toIso8601String(), 'ip' => $l->ip_address])->all() : [],
        ]);
    }

    public function suspend(Request $request, Organization $organization, RecordAudit $audit): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        if ($organization->suspended_at !== null) {
            return back()->with('error', 'Cette organisation est déjà suspendue.');
        }
        $organization->forceFill(['suspended_at' => now(), 'suspension_reason' => $data['reason']])->save();
        $audit->handle('organization.suspended', $request->user(), $organization->id, $organization, ['reason' => $data['reason']]);
        foreach (OrganizationRecipients::owners($organization) as $owner) {
            $owner->notify(new OrganizationStatusNotification($organization, 'suspended', ['reason' => $data['reason']]));
        }

        return back()->with('success', "« {$organization->name} » est suspendue. Ses données sont conservées.");
    }

    public function reactivate(Request $request, Organization $organization, RecordAudit $audit): RedirectResponse
    {
        if ($organization->suspended_at === null) {
            return back()->with('error', 'Cette organisation n\'est pas suspendue.');
        }
        $organization->forceFill(['suspended_at' => null, 'suspension_reason' => null])->save();
        $audit->handle('organization.reactivated', $request->user(), $organization->id, $organization);
        foreach (OrganizationRecipients::owners($organization) as $owner) {
            $owner->notify(new OrganizationStatusNotification($organization, 'reactivated'));
        }

        return back()->with('success', "« {$organization->name} » est réactivée.");
    }

    /** Accès support temporaire : motif obligatoire, durée limitée, propriétaires prévenus. */
    public function grantSupport(Request $request, Organization $organization, RecordAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
            'ticket_reference' => ['nullable', 'string', 'max:100'],
            'minutes' => ['required', 'integer', 'in:15,30,60,120'],
        ]);
        /** @var User $admin */
        $admin = $request->user();
        SupportAccessGrant::query()->where('organization_id', $organization->id)->where('user_id', $admin->id)->valid()->update(['revoked_at' => now(), 'revoked_by' => $admin->id]);
        $grant = SupportAccessGrant::query()->create([
            'organization_id' => $organization->id,
            'user_id' => $admin->id,
            'reason' => $data['reason'],
            'ticket_reference' => $data['ticket_reference'] ?? null,
            'expires_at' => now()->addMinutes((int) $data['minutes']),
        ]);
        $audit->handle('support.access_granted', $admin, $organization->id, $grant, ['minutes' => (int) $data['minutes'], 'reason' => $data['reason']]);
        foreach (OrganizationRecipients::owners($organization) as $owner) {
            $owner->notify(new OrganizationStatusNotification($organization, 'support_access', ['reason' => $data['reason'], 'expires_at' => $grant->expires_at->utc()->format('d/m/Y H:i')]));
        }

        return back()->with('success', "Accès support ouvert pour {$data['minutes']} minutes. Les propriétaires sont prévenus.");
    }

    public function revokeSupport(Request $request, Organization $organization, RecordAudit $audit): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $count = SupportAccessGrant::query()->where('organization_id', $organization->id)->valid()->update(['revoked_at' => now(), 'revoked_by' => $admin->id]);
        if ($count > 0) {
            $audit->handle('support.access_revoked', $admin, $organization->id, $organization);
        }

        return back()->with('success', 'Accès support révoqué.');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Organization>
     */
    private function query(array $filters): Builder
    {
        $query = Organization::query();
        if (is_string($filters['q'] ?? null) && trim($filters['q']) !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim($filters['q']))).'%';
            $query->where(fn ($w) => $w->whereRaw('lower(name) like ?', [$like])->orWhereRaw('lower(city) like ?', [$like])
                ->orWhereRaw('lower(coalesce(email, \'\')) like ?', [$like])->orWhereRaw('lower(coalesce(legal_name, \'\')) like ?', [$like]));
        }
        match ($filters['status'] ?? null) {
            'suspended' => $query->whereNotNull('suspended_at'),
            'archived' => $query->whereNotNull('archived_at'),
            'active' => $query->whereNull('suspended_at')->whereNull('archived_at'),
            default => null,
        };
        if (is_string($filters['country'] ?? null) && $filters['country'] !== '') {
            $query->where('country_code', $filters['country']);
        }
        if (is_string($filters['plan'] ?? null) && $filters['plan'] !== '') {
            $query->whereHas('subscriptions', fn ($q) => $q->current()->whereHas('plan', fn ($p) => $p->where('code', $filters['plan'])));
        }
        if (is_string($filters['subscription'] ?? null) && $filters['subscription'] !== '') {
            $filters['subscription'] === 'none'
                ? $query->whereDoesntHave('subscriptions', fn ($q) => $q->current())
                : $query->whereHas('subscriptions', fn ($q) => $q->where('status', $filters['subscription']));
        }

        return ($filters['sort'] ?? null) === 'name' ? $query->orderBy('name') : $query->latest('id');
    }

    /** @return array<string, mixed> */
    private function row(Organization $o): array
    {
        /** @var Subscription|null $sub */
        $sub = $o->relationLoaded('subscriptions') ? $o->subscriptions->first() : null;
        $status = $o->archived_at !== null ? 'archived' : ($o->suspended_at !== null ? 'suspended' : 'active');

        return [
            'ulid' => $o->ulid,
            'name' => $o->name,
            'city' => $o->city,
            'country' => $o->country_code,
            'status' => $status,
            'status_label' => ['archived' => 'Archivée', 'suspended' => 'Suspendue', 'active' => 'Active'][$status],
            'plan' => $sub?->terms['plan_name'],
            'subscription_status' => $sub?->status->value,
            'subscription_label' => $sub?->status->label() ?? 'Sans abonnement',
            'establishments_count' => (int) ($o->establishments_count ?? 0),
            'members_count' => (int) ($o->memberships_count ?? 0),
            'created_at' => $o->created_at->toIso8601String(),
            'suspended_at' => $o->suspended_at?->toIso8601String(),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function integrations(Organization $organization, IntegrationManager $manager): array
    {
        $existing = OrganizationIntegration::query()->with(['syncLogs' => fn ($q) => $q->limit(5)])->where('organization_id', $organization->id)->get()->keyBy('connector');
        $out = [];
        foreach ($manager->catalog() as $key => $c) {
            $i = $existing->get($key);
            $out[] = [
                'key' => $key, 'name' => $c['name'], 'category' => $c['category'], 'description' => $c['description'], 'availability' => $c['availability'],
                'blocker' => $manager->blocker($organization, $key),
                'status' => $i->status ?? 'inactive',
                'ulid' => $i?->ulid,
                'fields' => array_map(fn (string $f, array $m): array => [
                    'key' => $f, 'label' => $m['label'], 'secret' => $m['secret'],
                    'value' => $m['secret'] ? null : ($i?->config[$f] ?? null),
                    'is_set' => isset($i?->config[$f]),
                ], array_keys($c['fields']), $c['fields']),
                'logs' => $i?->syncLogs->map(fn ($l): array => ['status' => $l->status, 'message' => $l->message, 'at' => $l->created_at->toIso8601String()])->all() ?? [],
                'updated_at' => $i?->updated_at->toIso8601String(),
            ];
        }

        return $out;
    }
}
