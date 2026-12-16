<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Domain\Billing\Enums\BillingCycle;
use App\Domain\Billing\Enums\SubscriptionStatus;
use App\Domain\Billing\Models\Plan;
use App\Domain\Billing\Models\Subscription;
use App\Domain\Billing\Models\SubscriptionEvent;
use App\Domain\Billing\SubscriptionManager;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class SubscriptionController extends Controller
{
    public function __construct(private readonly SubscriptionManager $manager) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['status', 'plan', 'cycle', 'q']);
        $query = Subscription::query()->with(['organization:id,ulid,name,country_code', 'plan:id,code,version']);
        if (is_string($filters['status'] ?? null) && SubscriptionStatus::tryFrom($filters['status']) !== null) {
            $query->where('status', $filters['status']);
        } else {
            $query->current();
        }
        if (is_string($filters['plan'] ?? null) && $filters['plan'] !== '') {
            $query->whereHas('plan', fn ($q) => $q->where('code', $filters['plan']));
        }
        if (is_string($filters['cycle'] ?? null) && BillingCycle::tryFrom($filters['cycle']) !== null) {
            $query->where('billing_cycle', $filters['cycle']);
        }
        if (is_string($filters['q'] ?? null) && trim($filters['q']) !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim($filters['q']))).'%';
            $query->whereHas('organization', fn ($q) => $q->whereRaw('lower(name) like ?', [$like]));
        }
        $counts = Subscription::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('super-admin/subscriptions/Index', [
            'subscriptions' => $query->orderByRaw('coalesce(trial_ends_at, current_period_end) asc nulls last')->paginate(25)->withQueryString()
                ->through(fn (Subscription $s): array => self::present($s)),
            'filters' => $filters,
            'statuses' => array_map(fn (SubscriptionStatus $s): array => ['value' => $s->value, 'label' => $s->label(), 'count' => (int) ($counts[$s->value] ?? 0)], SubscriptionStatus::cases()),
            'plans' => Plan::query()->ordered()->get(['code', 'name']),
            'withoutSubscription' => Organization::query()->whereNull('archived_at')->whereDoesntHave('subscriptions', fn ($q) => $q->current())->count(),
        ]);
    }

    public function assign(Request $request, Organization $organization): RedirectResponse
    {
        $data = $request->validate([
            'plan' => ['required', 'string', 'exists:plans,ulid'],
            'billing_cycle' => ['required', Rule::enum(BillingCycle::class)],
            'trial_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);
        $plan = Plan::query()->where('ulid', $data['plan'])->firstOrFail();
        $this->manager->assign($organization, $plan, BillingCycle::from($data['billing_cycle']), isset($data['trial_days']) ? (int) $data['trial_days'] : null, $this->user($request));

        return back()->with('success', "Abonnement {$plan->name} attribué à « {$organization->name} ».");
    }

    public function action(Request $request, Subscription $subscription, string $action): RedirectResponse
    {
        $by = $this->user($request);
        $message = match ($action) {
            'renouveler' => [$this->manager->renew($subscription, $by), 'Abonnement renouvelé (enregistrement manuel, aucun paiement).'][1],
            'suspendre' => [$this->manager->suspend($subscription, $this->reason($request), $by), 'Abonnement suspendu.'][1],
            'reactiver' => [$this->manager->reactivate($subscription, $by), 'Abonnement réactivé.'][1],
            'resilier' => [$this->manager->cancel($subscription, $this->reason($request), $by), 'Abonnement résilié.'][1],
            'appliquer-version' => [$this->manager->applyCurrentPlanVersion($subscription, $by), 'Conditions de la version actuelle de l\'offre appliquées.'][1],
            default => abort(404),
        };

        return back()->with('success', $message);
    }

    public function changePlan(Request $request, Subscription $subscription): RedirectResponse
    {
        $data = $request->validate([
            'plan' => ['required', 'string', 'exists:plans,ulid'],
            'billing_cycle' => ['required', Rule::enum(BillingCycle::class)],
        ]);
        $plan = Plan::query()->where('ulid', $data['plan'])->firstOrFail();
        $this->manager->changePlan($subscription, $plan, BillingCycle::from($data['billing_cycle']), $this->user($request));

        return back()->with('success', "Offre changée pour {$plan->name}. Les quotas sont appliqués immédiatement, sans suppression de données.");
    }

    private function reason(Request $request): string
    {
        return (string) $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']])['reason'];
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    /** @return array<string, mixed> */
    public static function present(Subscription $s): array
    {
        $s->loadMissing(['organization:id,ulid,name,country_code', 'plan:id,code,version']);

        return [
            'ulid' => $s->ulid,
            'organization' => ['ulid' => $s->organization->ulid, 'name' => $s->organization->name, 'country' => $s->organization->country_code],
            'plan_name' => $s->terms['plan_name'],
            'plan_code' => $s->terms['plan_code'],
            'plan_version' => $s->plan_version,
            'plan_current_version' => $s->plan->version,
            'status' => $s->status->value,
            'status_label' => $s->status->label(),
            'cycle' => $s->billing_cycle->value,
            'cycle_label' => $s->billing_cycle->label(),
            'price_minor' => $s->price_minor,
            'currency' => $s->currency,
            'limits' => $s->terms['limits'],
            'features' => $s->terms['features'],
            'trial_ends_at' => $s->trial_ends_at?->toIso8601String(),
            'current_period_end' => $s->current_period_end?->toIso8601String(),
            'past_due_since' => $s->past_due_since?->toIso8601String(),
            'canceled_at' => $s->canceled_at?->toIso8601String(),
            'created_at' => $s->created_at->toIso8601String(),
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function events(Subscription $s): array
    {
        return array_values($s->events()->with('user:id,name')->limit(50)->get()->map(fn (SubscriptionEvent $e): array => [
            'id' => $e->id, 'type' => $e->type, 'from' => $e->from_status, 'to' => $e->to_status, 'data' => $e->data,
            'user' => $e->user?->name, 'at' => $e->created_at->toIso8601String(),
        ])->all());
    }
}
