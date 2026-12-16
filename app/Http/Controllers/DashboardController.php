<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Billing\QuotaGuard;
use App\Domain\Billing\SubscriptionManager;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Models\Membership;
use App\Domain\Tenancy\TenantContext;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(TenantContext $context, SubscriptionManager $subscriptions, QuotaGuard $quotas): Response
    {
        $establishment = $context->establishment();

        // Compteurs mis en cache par organisation (clé isolée par tenant).
        $counts = Cache::remember($context->cacheKey('dashboard:counts:'.$context->membership()->id), 30, fn (): array => [
            'establishments' => $context->establishmentsQuery()->count(),
            'activeEstablishments' => $context->establishmentsQuery()->where('is_active', true)->count(),
            'members' => $context->can(Permission::EmployeeView)
                ? Membership::query()->where('organization_id', $context->organizationId())->active()->count()
                : null,
            'pendingInvitations' => $context->can(Permission::EmployeeInvite)
                ? Invitation::query()->where('organization_id', $context->organizationId())->pending()->count()
                : null,
        ]);

        return Inertia::render('app/Dashboard', [
            'counts' => $counts,
            'establishment' => $establishment === null ? null : [
                'ulid' => $establishment->ulid,
                'name' => $establishment->name,
                'type' => $establishment->type->label(),
                'city' => $establishment->city,
                'services' => $establishment->serviceLabels(),
            ],
            'plan' => $this->plan($context, $subscriptions, $quotas),
        ]);
    }

    /**
     * Offre et quotas de l'organisation (sans montant : visible de toute l'équipe).
     *
     * @return array<string, mixed>
     */
    private function plan(TenantContext $context, SubscriptionManager $subscriptions, QuotaGuard $quotas): array
    {
        $organization = $context->organization();
        $subscription = $subscriptions->current($organization);
        $summary = $quotas->summary($organization);

        return [
            'name' => $subscription?->terms['plan_name'],
            'status' => $subscription?->status->value,
            'status_label' => $subscription?->status->label(),
            'trial_ends_at' => $subscription?->trial_ends_at?->toIso8601String(),
            'period_end' => $subscription?->current_period_end?->toIso8601String(),
            'quotas' => array_map(
                fn (string $key, array $q): array => ['key' => $key, ...$q],
                array_keys($summary),
                $summary,
            ),
        ];
    }
}
