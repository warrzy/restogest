<?php

declare(strict_types=1);

namespace App\Domain\Platform;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Billing\Enums\SubscriptionStatus;
use App\Domain\Billing\Models\Subscription;
use App\Domain\Platform\Models\MailLog;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Indicateurs de la plateforme, calculés uniquement sur les données réelles. */
final class PlatformMetrics
{
    /** @return array<string, mixed> */
    public function dashboard(int $days): array
    {
        $since = now()->subDays($days)->startOfDay();

        $subscriptions = Subscription::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($v) => (int) $v)->all();

        // Revenus récurrents : abonnements actifs payants, par devise, en unités mineures.
        $mrr = [];
        Subscription::query()->where('status', SubscriptionStatus::Active)->whereNotNull('price_minor')->where('price_minor', '>', 0)
            ->each(function (Subscription $s) use (&$mrr): void {
                $mrr[$s->currency] = ($mrr[$s->currency] ?? 0) + $s->monthlyAmountMinor();
            });
        $revenue = array_map(fn (string $currency, int $minor): array => ['currency' => $currency, 'mrr_minor' => $minor, 'arr_minor' => $minor * 12], array_keys($mrr), $mrr);

        // Conversion : essais terminés sur la période (convertis ou non).
        $endedTrials = Subscription::query()->where('had_trial', true)->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '>=', $since)->where('trial_ends_at', '<=', now())->count();
        $converted = Subscription::query()->where('had_trial', true)->whereNotNull('converted_at')->where('converted_at', '>=', $since)->count();

        return [
            'period_days' => $days,
            'counts' => [
                'organizations' => Organization::query()->whereNull('archived_at')->count(),
                'organizations_suspended' => Organization::query()->whereNotNull('suspended_at')->count(),
                'restaurants' => Establishment::query()->whereIn('type', ['restaurant', 'maquis', 'fast_food', 'pizzeria', 'grill', 'cafe', 'hotel_restaurant'])->count(),
                'establishments' => Establishment::query()->count(),
                'establishments_active' => Establishment::query()->where('is_active', true)->count(),
                'users' => User::query()->count(),
                'users_active' => User::query()->whereNull('deactivated_at')->count(),
                'users_suspended' => User::query()->whereNotNull('deactivated_at')->count(),
                'new_users' => User::query()->where('created_at', '>=', $since)->count(),
                'new_organizations' => Organization::query()->where('created_at', '>=', $since)->count(),
            ],
            'subscriptions' => array_map(
                fn (SubscriptionStatus $s): array => ['status' => $s->value, 'label' => $s->label(), 'count' => $subscriptions[$s->value] ?? 0],
                SubscriptionStatus::cases(),
            ),
            'revenue' => $revenue,
            'conversion' => $endedTrials > 0 ? ['rate_percent' => intdiv($converted * 1000, $endedTrials) / 10, 'converted' => $converted, 'ended' => $endedTrials] : null,
            'geography' => Organization::query()->whereNull('archived_at')
                ->selectRaw('country_code, count(*) as total')->groupBy('country_code')->orderByDesc('total')->limit(10)
                ->toBase()->get()->map(fn (object $r): array => ['country' => (string) ($r->country_code ?? ''), 'count' => (int) ($r->total ?? 0)])->all(),
            'series' => $this->series($since, $days),
            'activity' => AuditLog::query()->with('user:id,name')->latest('id')->limit(12)->get()
                ->map(fn (AuditLog $l): array => [
                    'id' => $l->id,
                    'action' => $l->action,
                    'label' => ActivityLabels::label($l->action),
                    'user' => $l->user?->name,
                    'at' => $l->created_at->toIso8601String(),
                ])->all(),
        ];
    }

    /** @return list<array{date: string, users: int, organizations: int}> */
    private function series(Carbon $since, int $days): array
    {
        $users = DB::table('users')->where('created_at', '>=', $since)->selectRaw('date(created_at) as d, count(*) as c')->groupByRaw('date(created_at)')->pluck('c', 'd');
        $orgs = DB::table('organizations')->where('created_at', '>=', $since)->selectRaw('date(created_at) as d, count(*) as c')->groupByRaw('date(created_at)')->pluck('c', 'd');
        $out = [];
        for ($i = $days; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $out[] = ['date' => $d, 'users' => (int) ($users[$d] ?? 0), 'organizations' => (int) ($orgs[$d] ?? 0)];
        }

        return $out;
    }

    /** @return list<array{kind: string, level: string, title: string, href: string|null}> */
    public function notifications(): array
    {
        $items = [];
        $ending = Subscription::query()->where('status', SubscriptionStatus::Trialing)->whereBetween('trial_ends_at', [now(), now()->addDays(3)])->count();
        if ($ending > 0) {
            $items[] = ['kind' => 'trial_ending', 'level' => 'warning', 'title' => "{$ending} essai(s) se terminent dans les 3 jours", 'href' => route('super-admin.subscriptions.index', ['status' => 'trialing'])];
        }
        $pastDue = Subscription::query()->where('status', SubscriptionStatus::PastDue)->count();
        if ($pastDue > 0) {
            $items[] = ['kind' => 'past_due', 'level' => 'danger', 'title' => "{$pastDue} abonnement(s) impayé(s)", 'href' => route('super-admin.subscriptions.index', ['status' => 'past_due'])];
        }
        $failed = MailLog::query()->where('status', 'failed')->where('created_at', '>=', now()->subDays(7))->count();
        if ($failed > 0) {
            $items[] = ['kind' => 'mail_failed', 'level' => 'danger', 'title' => "{$failed} e-mail(s) en échec cette semaine", 'href' => route('super-admin.mail.index')];
        }
        $suspended = Organization::query()->whereNotNull('suspended_at')->count();
        if ($suspended > 0) {
            $items[] = ['kind' => 'suspended', 'level' => 'info', 'title' => "{$suspended} organisation(s) suspendue(s)", 'href' => route('super-admin.organizations.index', ['status' => 'suspended'])];
        }
        $newOrgs = Organization::query()->where('created_at', '>=', now()->subDay())->count();
        if ($newOrgs > 0) {
            $items[] = ['kind' => 'new_orgs', 'level' => 'info', 'title' => "{$newOrgs} nouvelle(s) organisation(s) depuis hier", 'href' => route('super-admin.organizations.index', ['sort' => 'recent'])];
        }

        return $items;
    }
}
