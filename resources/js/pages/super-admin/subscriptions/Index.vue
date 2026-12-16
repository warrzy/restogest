<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';

import Pagination from '@/components/admin/Pagination.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import SuperAdminLayout from '@/layouts/SuperAdminLayout.vue';
import { formatDate, formatMoney } from '@/lib/format';
import type { Paginated } from '@/types/global';

interface Row {
    ulid: string;
    organization: { ulid: string; name: string; country: string };
    plan_name: string;
    plan_version: number;
    plan_current_version: number;
    status: string;
    status_label: string;
    cycle: string;
    cycle_label: string;
    price_minor: number | null;
    currency: string;
    trial_ends_at: string | null;
    current_period_end: string | null;
}

const props = defineProps<{
    subscriptions: Paginated<Row>;
    filters: Record<string, string | undefined>;
    statuses: { value: string; label: string; count: number }[];
    plans: { code: string; name: string }[];
    withoutSubscription: number;
}>();
const f = reactive({
    status: props.filters.status ?? '',
    plan: props.filters.plan ?? '',
    cycle: props.filters.cycle ?? '',
    q: props.filters.q ?? '',
});
let timer: ReturnType<typeof setTimeout> | undefined;
watch(f, () => {
    clearTimeout(timer);
    timer = setTimeout(
        () =>
            router.get('/super-admin/abonnements', Object.fromEntries(Object.entries(f).filter(([, v]) => v)), {
                preserveState: true,
                replace: true,
            }),
        250,
    );
});
const due = (r: Row) => (r.status === 'trialing' ? r.trial_ends_at : r.current_period_end);
const soon = (iso: string | null) => iso !== null && new Date(iso).getTime() - Date.now() < 3 * 86400000;
</script>

<template>
    <SuperAdminLayout
        title="Abonnements"
        subtitle="Aucun paiement réel n'est traité : renouvellements et changements sont des enregistrements administratifs journalisés."
    >
        <div class="mb-3 flex flex-wrap gap-1.5" role="group" aria-label="Statut" data-testid="status-filter">
            <button
                type="button"
                class="rounded-full border px-3 py-1 text-sm"
                :class="f.status === '' ? 'border-admin bg-admin text-white' : 'border-border bg-card'"
                @click="f.status = ''"
            >
                En cours
            </button>
            <button
                v-for="s in statuses"
                :key="s.value"
                type="button"
                class="rounded-full border px-3 py-1 text-sm"
                :class="f.status === s.value ? 'border-admin bg-admin text-white' : 'border-border bg-card'"
                @click="f.status = s.value"
            >
                {{ s.label }} <span class="tabular-nums opacity-70">{{ s.count }}</span>
            </button>
        </div>
        <div class="mb-3 flex flex-wrap gap-2">
            <input
                v-model="f.q"
                type="search"
                placeholder="Organisation…"
                aria-label="Organisation"
                class="h-10 min-w-48 flex-1 rounded-lg border border-input bg-card px-3 text-sm"
            />
            <select
                v-model="f.plan"
                class="h-10 rounded-lg border border-input bg-card px-2.5 text-sm"
                aria-label="Offre"
            >
                <option value="">Toutes les offres</option>
                <option v-for="p in plans" :key="p.code" :value="p.code">{{ p.name }}</option>
            </select>
            <select
                v-model="f.cycle"
                class="h-10 rounded-lg border border-input bg-card px-2.5 text-sm"
                aria-label="Cycle"
            >
                <option value="">Tous les cycles</option>
                <option value="free">Gratuit</option>
                <option value="monthly">Mensuel</option>
                <option value="yearly">Annuel</option>
            </select>
        </div>
        <p v-if="withoutSubscription" class="mb-3 text-sm text-muted-foreground">
            <Link href="/super-admin/entreprises?subscription=none" class="font-medium text-brand hover:underline"
                >{{ withoutSubscription }} organisation(s) sans abonnement</Link
            >
            — attribuez-en un depuis leur fiche.
        </p>
        <div class="overflow-x-auto rounded-xl border border-border bg-card">
            <table class="w-full min-w-[720px] text-sm" data-testid="subscriptions-table">
                <thead class="bg-muted/60 text-left text-xs text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2.5">Organisation</th>
                        <th class="px-3 py-2.5">Offre</th>
                        <th class="px-3 py-2.5">Statut</th>
                        <th class="px-3 py-2.5">Cycle</th>
                        <th class="px-3 py-2.5 text-right">Montant</th>
                        <th class="px-4 py-2.5 text-right">Échéance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-for="s in subscriptions.data" :key="s.ulid" class="hover:bg-muted/40">
                        <td class="px-4 py-2.5">
                            <Link
                                :href="`/super-admin/entreprises/${s.organization.ulid}?onglet=abonnement`"
                                class="font-semibold text-admin hover:underline"
                                >{{ s.organization.name }}</Link
                            >
                        </td>
                        <td class="px-3 py-2.5">
                            {{ s.plan_name }}
                            <span v-if="s.plan_version < s.plan_current_version" class="text-xs text-status-info"
                                >(v{{ s.plan_version }})</span
                            >
                        </td>
                        <td class="px-3 py-2.5"><StatusBadge :status="s.status" :label="s.status_label" /></td>
                        <td class="px-3 py-2.5">{{ s.cycle_label }}</td>
                        <td class="px-3 py-2.5 text-right tabular-nums">
                            {{ s.cycle === 'free' ? '—' : formatMoney(s.price_minor, s.currency) }}
                        </td>
                        <td
                            class="px-4 py-2.5 text-right"
                            :class="soon(due(s)) ? 'font-semibold text-status-warning' : 'text-muted-foreground'"
                        >
                            {{ formatDate(due(s)) }}
                        </td>
                    </tr>
                </tbody>
            </table>
            <p v-if="!subscriptions.data.length" class="px-4 py-10 text-center text-sm text-muted-foreground">
                Aucun abonnement dans cette catégorie.
            </p>
        </div>
        <div class="mt-3">
            <Pagination
                :links="subscriptions.links"
                :from="subscriptions.from"
                :to="subscriptions.to"
                :total="subscriptions.total"
            />
        </div>
    </SuperAdminLayout>
</template>
