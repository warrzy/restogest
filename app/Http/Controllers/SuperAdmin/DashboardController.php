<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Domain\Platform\PlatformMetrics;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Health\SystemHealth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public const array PERIODS = [7, 30, 90, 365];

    public function __invoke(Request $request, PlatformMetrics $metrics, SystemHealth $health): Response
    {
        $period = (int) $request->query('periode', '30');
        $period = in_array($period, self::PERIODS, true) ? $period : 30;

        return Inertia::render('super-admin/Dashboard', [
            'metrics' => $metrics->dashboard($period),
            'periods' => self::PERIODS,
            'system' => $health->details(),
        ]);
    }

    /** Recherche administrative globale (organisations et utilisateurs). */
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['organizations' => [], 'users' => []]);
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($q)).'%';

        return response()->json([
            'organizations' => Organization::query()
                ->where(fn ($w) => $w->whereRaw('lower(name) like ?', [$like])->orWhereRaw('lower(city) like ?', [$like])->orWhereRaw('lower(coalesce(email, \'\')) like ?', [$like]))
                ->orderBy('name')->limit(6)->get(['ulid', 'name', 'city', 'country_code', 'suspended_at'])
                ->map(fn (Organization $o): array => ['ulid' => $o->ulid, 'title' => $o->name, 'subtitle' => "{$o->city} · {$o->country_code}", 'suspended' => $o->suspended_at !== null, 'href' => route('super-admin.organizations.show', $o)])->all(),
            'users' => User::query()
                ->where(fn ($w) => $w->whereRaw('lower(name) like ?', [$like])->orWhereRaw('lower(email) like ?', [$like])->orWhereRaw('coalesce(phone, \'\') like ?', [$like]))
                ->orderBy('name')->limit(6)->get(['ulid', 'name', 'email', 'deactivated_at'])
                ->map(fn (User $u): array => ['ulid' => $u->ulid, 'title' => $u->name, 'subtitle' => $u->email, 'suspended' => $u->deactivated_at !== null, 'href' => route('super-admin.users.show', $u)])->all(),
        ]);
    }
}
