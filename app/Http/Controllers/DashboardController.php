<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Models\Membership;
use App\Domain\Tenancy\TenantContext;
use App\Support\Health\SystemHealth;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(SystemHealth $health, TenantContext $context): Response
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
            'system' => $health->report(),
        ]);
    }
}
