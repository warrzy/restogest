<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import {
    Activity,
    Building2,
    CircleCheck,
    CircleX,
    CreditCard,
    Globe,
    Mail,
    Plus,
    Server,
    UserPlus,
} from '@lucide/vue';
import { computed } from 'vue';

import KpiTile from '@/components/admin/KpiTile.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import TrendChart from '@/components/admin/TrendChart.vue';
import { Button } from '@/components/ui/button';
import SuperAdminLayout from '@/layouts/SuperAdminLayout.vue';
import { formatMoney, relativeTime } from '@/lib/format';

interface Metrics {
    period_days: number;
    counts: Record<string, number>;
    subscriptions: { status: string; label: string; count: number }[];
    revenue: { currency: string; mrr_minor: number; arr_minor: number }[];
    conversion: { rate_percent: number; converted: number; ended: number } | null;
    geography: { country: string; count: number }[];
    series: { date: string; users: number; organizations: number }[];
    activity: { id: number; action: string; label: string; user: string | null; at: string }[];
}

const props = defineProps<{
    metrics: Metrics;
    periods: number[];
    system: {
        report: { healthy: boolean; checks: { key: string; label: string; healthy: boolean }[] };
        queue: { connection: string; pending: number | null; failed: number };
        runtime: Record<string, string>;
    };
}>();

const c = computed(() => props.metrics.counts);
const subTotal = computed(() => props.metrics.subscriptions.reduce((s, x) => s + x.count, 0));
const geoMax = computed(() => Math.max(1, ...props.metrics.geography.map((g) => g.count)));
const countryName = (code: string) => {
    try {
        return new Intl.DisplayNames(['fr'], { type: 'region' }).of(code) ?? code;
    } catch {
        return code;
    }
};
const periodLabel = (d: number) =>
    ({ 7: '7 jours', 30: '30 jours', 90: '90 jours', 365: '12 mois' })[d] ?? `${d} jours`;
const setPeriod = (d: number) =>
    router.get('/super-admin', { periode: d }, { preserveScroll: true, preserveState: true, replace: true });
const subTone: Record<string, string> = {
    trialing: 'bg-status-info',
    active: 'bg-status-success',
    past_due: 'bg-status-warning',
    suspended: 'bg-status-danger',
    canceled: 'bg-status-neutral',
    expired: 'bg-muted-foreground',
};
</script>

<template>
    <SuperAdminLayout
        title="Tableau de bord"
        subtitle="Vue d'ensemble de la plateforme NABA RESTO, calculée sur les données réelles."
    >
        <template #actions>
            <div
                class="flex rounded-lg border border-border bg-card p-0.5"
                role="group"
                aria-label="Période"
                data-testid="period-filter"
            >
                <button
                    v-for="d in periods"
                    :key="d"
                    type="button"
                    class="rounded-md px-3 py-1.5 text-sm font-medium"
                    :class="
                        d === metrics.period_days
                            ? 'bg-admin text-white'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    :aria-pressed="d === metrics.period_days"
                    @click="setPeriod(d)"
                >
                    {{ periodLabel(d) }}
                </button>
            </div>
        </template>

        <!-- Indicateurs -->
        <section aria-label="Indicateurs clés" class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-6">
            <KpiTile
                label="Organisations"
                :value="c.organizations ?? 0"
                :detail="`${c.organizations_suspended} suspendue(s)`"
                testid="kpi-organizations"
            />
            <KpiTile
                label="Restaurants"
                :value="c.restaurants ?? 0"
                detail="Restaurants, maquis, grills…"
                accent="brand"
            />
            <KpiTile
                label="Établissements"
                :value="c.establishments ?? 0"
                :detail="`${c.establishments_active} actif(s)`"
                accent="brand"
                testid="kpi-establishments"
            />
            <KpiTile
                label="Utilisateurs"
                :value="c.users ?? 0"
                :detail="`${c.users_active} actifs · ${c.users_suspended} suspendus`"
                accent="indigo"
            />
            <KpiTile
                label="Nouveaux inscrits"
                :value="c.new_users ?? 0"
                :detail="`sur ${periodLabel(metrics.period_days)}`"
                accent="indigo"
                testid="kpi-new-users"
            />
            <KpiTile
                label="Conversion des essais"
                :value="metrics.conversion ? `${metrics.conversion.rate_percent.toLocaleString('fr-FR')} %` : '—'"
                :detail="
                    metrics.conversion
                        ? `${metrics.conversion.converted} sur ${metrics.conversion.ended} essais terminés`
                        : 'Non calculable : aucun essai terminé'
                "
            />
        </section>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <!-- Inscriptions -->
            <section class="rounded-xl border border-border bg-card p-4 xl:col-span-2" aria-labelledby="signups-title">
                <div class="mb-3 flex items-baseline justify-between gap-2">
                    <h2 id="signups-title" class="font-display text-lg font-bold text-admin">Inscriptions</h2>
                    <span class="text-xs text-muted-foreground">par jour · {{ periodLabel(metrics.period_days) }}</span>
                </div>
                <TrendChart :points="metrics.series" />
            </section>

            <!-- Abonnements -->
            <section class="rounded-xl border border-border bg-card p-4" aria-labelledby="subs-title">
                <div class="mb-3 flex items-baseline justify-between">
                    <h2 id="subs-title" class="font-display text-lg font-bold text-admin">Abonnements</h2>
                    <Link href="/super-admin/abonnements" class="text-xs font-medium text-brand hover:underline"
                        >Gérer</Link
                    >
                </div>
                <div v-if="subTotal" class="mb-4 flex h-2.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                    <span
                        v-for="s in metrics.subscriptions.filter((x) => x.count)"
                        :key="s.status"
                        :class="subTone[s.status]"
                        :style="{ width: `${(s.count / subTotal) * 100}%` }"
                    />
                </div>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-sm" data-testid="subscription-counts">
                    <div
                        v-for="s in metrics.subscriptions"
                        :key="s.status"
                        class="flex items-center justify-between gap-2"
                    >
                        <dt class="flex items-center gap-2">
                            <span class="size-2 rounded-full" :class="subTone[s.status]" />{{ s.label }}
                        </dt>
                        <dd class="font-semibold tabular-nums">{{ s.count }}</dd>
                    </div>
                </dl>
                <div class="mt-4 border-t border-border pt-3">
                    <p class="text-xs font-medium text-muted-foreground">Revenus récurrents</p>
                    <template v-if="metrics.revenue.length">
                        <div
                            v-for="r in metrics.revenue"
                            :key="r.currency"
                            class="mt-1 flex items-baseline justify-between gap-2"
                            data-testid="revenue"
                        >
                            <span class="font-display text-xl font-extrabold text-admin tabular-nums">{{
                                formatMoney(r.mrr_minor, r.currency)
                            }}</span>
                            <span class="text-xs text-muted-foreground"
                                >MRR · ARR {{ formatMoney(r.arr_minor, r.currency) }}</span
                            >
                        </div>
                    </template>
                    <p v-else class="mt-1 text-sm text-muted-foreground" data-testid="revenue-empty">
                        Aucun revenu récurrent : aucun abonnement payant actif. Les essais et offres gratuites ne sont
                        pas comptés.
                    </p>
                </div>
            </section>
        </div>

        <div class="mt-4 grid gap-4 lg:grid-cols-2 xl:grid-cols-3">
            <!-- Activité -->
            <section class="rounded-xl border border-border bg-card p-4 xl:col-span-1" aria-labelledby="activity-title">
                <h2 id="activity-title" class="mb-2 flex items-center gap-2 font-display text-lg font-bold text-admin">
                    <Activity class="size-4.5" aria-hidden="true" />Dernières activités
                </h2>
                <ol v-if="metrics.activity.length" class="divide-y divide-border text-sm" data-testid="activity">
                    <li
                        v-for="a in metrics.activity"
                        :key="a.id"
                        class="flex items-baseline justify-between gap-3 py-2"
                    >
                        <span class="min-w-0">
                            <span class="font-medium">{{ a.label }}</span>
                            <span v-if="a.user" class="block truncate text-xs text-muted-foreground">{{ a.user }}</span>
                        </span>
                        <time :datetime="a.at" class="shrink-0 text-xs text-muted-foreground">{{
                            relativeTime(a.at)
                        }}</time>
                    </li>
                </ol>
                <p v-else class="py-6 text-center text-sm text-muted-foreground">Aucune activité enregistrée.</p>
            </section>

            <!-- Géographie -->
            <section class="rounded-xl border border-border bg-card p-4" aria-labelledby="geo-title">
                <h2 id="geo-title" class="mb-3 flex items-center gap-2 font-display text-lg font-bold text-admin">
                    <Globe class="size-4.5" aria-hidden="true" />Répartition géographique
                </h2>
                <ul v-if="metrics.geography.length" class="flex flex-col gap-2.5" data-testid="geography">
                    <li v-for="g in metrics.geography" :key="g.country" class="text-sm">
                        <div class="flex justify-between">
                            <span>{{ countryName(g.country) }}</span><span class="font-semibold tabular-nums">{{
                                g.count
                            }}</span>
                        </div>
                        <div class="mt-1 h-1.5 rounded-full bg-muted">
                            <div
                                class="h-full rounded-full bg-brand-indigo"
                                :style="{ width: `${(g.count / geoMax) * 100}%` }"
                            />
                        </div>
                    </li>
                </ul>
                <p v-else class="py-6 text-center text-sm text-muted-foreground">Aucune organisation pour le moment.</p>
            </section>

            <!-- Actions rapides + état technique -->
            <div class="flex flex-col gap-4">
                <section class="rounded-xl border border-border bg-card p-4" aria-labelledby="quick-title">
                    <h2 id="quick-title" class="mb-3 font-display text-lg font-bold text-admin">Actions rapides</h2>
                    <div class="grid grid-cols-2 gap-2">
                        <Button as-child variant="outline" class="justify-start"
                            ><Link href="/super-admin/entreprises"><Building2 />Entreprises</Link></Button
                        >
                        <Button as-child variant="outline" class="justify-start"
                            ><Link href="/super-admin/offres/nouvelle"><Plus />Nouvelle offre</Link></Button
                        >
                        <Button as-child variant="outline" class="justify-start"
                            ><Link href="/super-admin/abonnements?status=trialing"><CreditCard />Essais</Link></Button
                        >
                        <Button as-child variant="outline" class="justify-start"
                            ><Link href="/super-admin/site/accueil"><Globe />Éditer le site</Link></Button
                        >
                        <Button as-child variant="outline" class="justify-start"
                            ><Link href="/super-admin/emails"><Mail />E-mails</Link></Button
                        >
                        <Button as-child variant="outline" class="justify-start"
                            ><Link href="/super-admin/utilisateurs?role=platform"><UserPlus />Admins</Link></Button
                        >
                    </div>
                </section>

                <section
                    class="rounded-xl border border-border bg-admin p-4 text-admin-foreground"
                    aria-labelledby="system-title"
                    data-testid="system-status"
                >
                    <div class="mb-3 flex items-center justify-between">
                        <h2 id="system-title" class="flex items-center gap-2 font-display text-lg font-bold text-white">
                            <Server class="size-4.5" aria-hidden="true" />État technique
                        </h2>
                        <StatusBadge
                            :tone="system.report.healthy ? 'success' : 'danger'"
                            :label="system.report.healthy ? 'Opérationnel' : 'Incident'"
                        />
                    </div>
                    <ul class="flex flex-col gap-2 text-sm">
                        <li
                            v-for="check in system.report.checks"
                            :key="check.key"
                            class="flex items-center gap-2"
                            :data-testid="`service-${check.key}`"
                            :data-healthy="check.healthy"
                        >
                            <component
                                :is="check.healthy ? CircleCheck : CircleX"
                                class="size-4"
                                :class="check.healthy ? 'text-brand-gold' : 'text-red-300'"
                                aria-hidden="true"
                            />
                            <span class="flex-1">{{ check.label }}</span>
                            <span class="text-xs text-admin-muted">{{ check.healthy ? 'OK' : 'Indisponible' }}</span>
                        </li>
                        <li class="flex items-center gap-2">
                            <component
                                :is="system.queue.failed === 0 ? CircleCheck : CircleX"
                                class="size-4"
                                :class="system.queue.failed === 0 ? 'text-brand-gold' : 'text-red-300'"
                                aria-hidden="true"
                            />
                            <span class="flex-1">File « {{ system.queue.connection }} »</span>
                            <span class="text-xs text-admin-muted"
                                >{{ system.queue.pending ?? '?' }} en attente · {{ system.queue.failed }} en échec</span
                            >
                        </li>
                    </ul>
                    <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-1 border-t border-admin-line pt-3 text-xs">
                        <template v-for="(v, k) in system.runtime" :key="k">
                            <dt class="text-admin-muted">{{ k }}</dt>
                            <dd class="truncate text-right">{{ v }}</dd>
                        </template>
                    </dl>
                </section>
            </div>
        </div>
    </SuperAdminLayout>
</template>
