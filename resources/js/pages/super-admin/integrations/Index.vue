<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plug } from '@lucide/vue';
import { computed } from 'vue';

import StatusBadge from '@/components/admin/StatusBadge.vue';
import { INTEGRATION_LABELS } from '@/components/admin/statuses';
import SuperAdminLayout from '@/layouts/SuperAdminLayout.vue';
import { formatDate } from '@/lib/format';

const props = defineProps<{
    connectors: {
        key: string;
        name: string;
        category: string;
        description: string;
        availability: string;
        feature: string | null;
        enabled: boolean;
        usage: Record<string, number>;
        fields: string[];
    }[];
    categories: Record<string, string>;
    recent: {
        connector: string;
        status: string;
        organization: string;
        organization_ulid: string;
        at: string;
        error: string | null;
    }[];
}>();
const grouped = computed(() =>
    Object.entries(props.categories).map(([key, label]) => ({
        key,
        label,
        items: props.connectors.filter((c) => c.category === key),
    })),
);
</script>

<template>
    <SuperAdminLayout
        title="Intégrations"
        subtitle="Catalogue des connecteurs de l'écosystème. L'activation se fait par entreprise, selon son offre ; aucune connexion réelle n'est établie à ce stade."
    >
        <div class="grid gap-4 xl:grid-cols-3">
            <div class="flex flex-col gap-5 xl:col-span-2">
                <section v-for="g in grouped" :key="g.key" :aria-labelledby="`cat-${g.key}`">
                    <h2 :id="`cat-${g.key}`" class="mb-2 font-display text-lg font-bold text-admin">{{ g.label }}</h2>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <article
                            v-for="c in g.items"
                            :key="c.key"
                            class="flex flex-col rounded-xl border border-border bg-card p-4"
                            :data-testid="`connector-${c.key}`"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="flex items-center gap-2 font-semibold">
                                    <Plug class="size-4 text-brand-gold" aria-hidden="true" />{{ c.name }}
                                </h3>
                                <StatusBadge
                                    :tone="
                                        c.availability === 'available' ? (c.enabled ? 'success' : 'neutral') : 'info'
                                    "
                                    :label="
                                        c.availability === 'available'
                                            ? c.enabled
                                                ? 'Disponible'
                                                : 'Désactivé'
                                            : 'Prévu'
                                    "
                                />
                            </div>
                            <p class="mt-1 flex-1 text-sm text-muted-foreground">{{ c.description }}</p>
                            <p v-if="c.fields.length" class="mt-2 text-xs text-muted-foreground">
                                Paramètres : {{ c.fields.join(', ') }}
                            </p>
                            <p class="mt-2 text-xs text-muted-foreground">
                                <template v-if="Object.keys(c.usage).length"
                                    ><span v-for="(n, s) in c.usage" :key="s" class="mr-2"
                                        >{{ INTEGRATION_LABELS[s] ?? s }} : {{ n }}</span
                                    ></template
                                >
                                <template v-else>Aucune entreprise configurée.</template>
                            </p>
                        </article>
                    </div>
                </section>
            </div>
            <section class="self-start rounded-xl border border-border bg-card p-4">
                <h2 class="font-display text-lg font-bold text-admin">Dernières modifications</h2>
                <ol v-if="recent.length" class="mt-2 divide-y divide-border text-sm">
                    <li v-for="(r, i) in recent" :key="i" class="py-2">
                        <Link
                            :href="`/super-admin/entreprises/${r.organization_ulid}?onglet=integrations`"
                            class="font-medium text-admin hover:underline"
                            >{{ r.organization }}</Link
                        >
                        <span class="block text-xs text-muted-foreground"
                            >{{ r.connector }} · {{ INTEGRATION_LABELS[r.status] ?? r.status }} ·
                            {{ formatDate(r.at, true) }}</span
                        >
                    </li>
                </ol>
                <p v-else class="mt-2 text-sm text-muted-foreground">
                    Configurez un connecteur depuis l'onglet « Intégrations » d'une entreprise.
                </p>
                <p class="mt-4 border-t border-border pt-3 text-xs text-muted-foreground">
                    Architecture prête : API v1 documentée (OpenAPI), webhooks signés HMAC, clé d'idempotence et SSO
                    prévus — voir docs/API.md.
                </p>
            </section>
        </div>
    </SuperAdminLayout>
</template>
