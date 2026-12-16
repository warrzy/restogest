<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Download, Search } from '@lucide/vue';
import { reactive, watch } from 'vue';

import Pagination from '@/components/admin/Pagination.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import SuperAdminLayout from '@/layouts/SuperAdminLayout.vue';
import { formatDate } from '@/lib/format';
import type { Paginated } from '@/types/global';

interface Row {
    ulid: string;
    name: string;
    city: string;
    country: string;
    status: string;
    status_label: string;
    plan: string | null;
    subscription_status: string | null;
    subscription_label: string;
    establishments_count: number;
    members_count: number;
    created_at: string;
}

const props = defineProps<{
    organizations: Paginated<Row>;
    filters: Record<string, string | undefined>;
    plans: { code: string; name: string }[];
    countries: string[];
}>();

const f = reactive({
    q: props.filters.q ?? '',
    status: props.filters.status ?? '',
    plan: props.filters.plan ?? '',
    country: props.filters.country ?? '',
    subscription: props.filters.subscription ?? '',
    sort: props.filters.sort ?? '',
});
let timer: ReturnType<typeof setTimeout> | undefined;
watch(f, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        const query = Object.fromEntries(Object.entries(f).filter(([, v]) => v !== ''));
        router.get('/super-admin/entreprises', query, { preserveState: true, preserveScroll: true, replace: true });
    }, 250);
});
const exportUrl = () =>
    `/super-admin/entreprises/export?${new URLSearchParams(Object.entries(f).filter(([, v]) => v !== '') as [string, string][]).toString()}`;
const select = 'h-10 rounded-lg border border-input bg-card px-2.5 text-sm';
</script>

<template>
    <SuperAdminLayout title="Entreprises clientes" :subtitle="`${organizations.total} organisation(s)`">
        <template #actions>
            <Button as-child variant="outline"
                ><a :href="exportUrl()" data-testid="export-organizations"><Download />Exporter (CSV)</a></Button
            >
        </template>

        <div class="mb-3 flex flex-wrap gap-2" role="search">
            <label class="relative min-w-56 flex-1">
                <span class="sr-only">Rechercher</span>
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <input
                    v-model="f.q"
                    type="search"
                    placeholder="Nom, ville, e-mail, raison sociale…"
                    class="h-10 w-full rounded-lg border border-input bg-card pr-3 pl-9 text-sm"
                    data-testid="organizations-search"
                />
            </label>
            <select v-model="f.status" :class="select" aria-label="Statut">
                <option value="">Tous les statuts</option>
                <option value="active">Actives</option>
                <option value="suspended">Suspendues</option>
                <option value="archived">Archivées</option>
            </select>
            <select v-model="f.subscription" :class="select" aria-label="Abonnement">
                <option value="">Tous les abonnements</option>
                <option value="trialing">Essai</option>
                <option value="active">Actif</option>
                <option value="past_due">Impayé</option>
                <option value="suspended">Suspendu</option>
                <option value="expired">Expiré</option>
                <option value="none">Sans abonnement</option>
            </select>
            <select v-model="f.plan" :class="select" aria-label="Offre">
                <option value="">Toutes les offres</option>
                <option v-for="p in plans" :key="p.code" :value="p.code">{{ p.name }}</option>
            </select>
            <select v-model="f.country" :class="select" aria-label="Pays">
                <option value="">Tous les pays</option>
                <option v-for="c in countries" :key="c" :value="c">{{ c }}</option>
            </select>
            <select v-model="f.sort" :class="select" aria-label="Tri">
                <option value="">Plus récentes</option>
                <option value="name">Nom</option>
            </select>
        </div>

        <div class="overflow-hidden rounded-xl border border-border bg-card">
            <table class="hidden w-full text-sm md:table" data-testid="organizations-table">
                <thead class="sticky top-16 bg-muted/60 text-left text-xs text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2.5 font-semibold">Entreprise</th>
                        <th class="px-3 py-2.5 font-semibold">Statut</th>
                        <th class="px-3 py-2.5 font-semibold">Offre</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Établ.</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Utilis.</th>
                        <th class="px-4 py-2.5 text-right font-semibold">Créée le</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-for="o in organizations.data" :key="o.ulid" class="hover:bg-muted/40">
                        <td class="px-4 py-2.5">
                            <Link
                                :href="`/super-admin/entreprises/${o.ulid}`"
                                class="font-semibold text-admin hover:underline"
                                >{{ o.name }}</Link
                            >
                            <span class="block text-xs text-muted-foreground">{{ o.city }} · {{ o.country }}</span>
                        </td>
                        <td class="px-3 py-2.5"><StatusBadge :status="o.status" :label="o.status_label" /></td>
                        <td class="px-3 py-2.5">
                            <span class="block">{{ o.plan ?? '—' }}</span>
                            <StatusBadge :status="o.subscription_status" :label="o.subscription_label" />
                        </td>
                        <td class="px-3 py-2.5 text-right tabular-nums">{{ o.establishments_count }}</td>
                        <td class="px-3 py-2.5 text-right tabular-nums">{{ o.members_count }}</td>
                        <td class="px-4 py-2.5 text-right text-muted-foreground">{{ formatDate(o.created_at) }}</td>
                    </tr>
                </tbody>
            </table>
            <ul class="divide-y divide-border md:hidden">
                <li v-for="o in organizations.data" :key="o.ulid">
                    <Link :href="`/super-admin/entreprises/${o.ulid}`" class="flex flex-col gap-1.5 px-4 py-3">
                        <span class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-admin">{{ o.name }}</span>
                            <StatusBadge :status="o.status" :label="o.status_label" />
                        </span>
                        <span class="text-xs text-muted-foreground"
                            >{{ o.city }} · {{ o.plan ?? 'Sans offre' }} · {{ o.establishments_count }} établ. ·
                            {{ o.members_count }} utilis.</span
                        >
                    </Link>
                </li>
            </ul>
            <p v-if="!organizations.data.length" class="px-4 py-10 text-center text-sm text-muted-foreground">
                Aucune entreprise ne correspond à ces filtres.
            </p>
        </div>
        <div class="mt-3">
            <Pagination
                :links="organizations.links"
                :from="organizations.from"
                :to="organizations.to"
                :total="organizations.total"
            />
        </div>
    </SuperAdminLayout>
</template>
