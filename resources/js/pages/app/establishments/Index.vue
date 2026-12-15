<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Building2, Plus, Search } from '@lucide/vue';
import { reactive, watch } from 'vue';

import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Option } from '@/types/global';

interface Row {
    ulid: string;
    name: string;
    type: string;
    city: string;
    country: string;
    currency: string;
    is_active: boolean;
    services: string[];
    is_current: boolean;
}

const props = defineProps<{
    establishments: Row[];
    filters: { q: string; status: string; type: string };
    types: Option[];
    can: { create: boolean };
}>();

const filters = reactive({ ...props.filters });
let timer: ReturnType<typeof setTimeout> | undefined;
watch(filters, () => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get('/app/etablissements', { ...filters }, { preserveState: true, replace: true, preserveScroll: true });
    }, 300);
});
</script>

<template>
    <AppLayout title="Établissements" :breadcrumbs="[{ label: 'Établissements' }]">
        <div class="flex flex-col gap-5">
            <PageHeader
                title="Vos établissements"
                description="Restaurants et points de vente de l'organisation auxquels vous avez accès."
            >
                <template #actions>
                    <Button v-if="can.create" as-child data-testid="establishment-create">
                        <Link href="/app/etablissements/nouveau"><Plus aria-hidden="true" /> Nouvel établissement</Link>
                    </Button>
                </template>
            </PageHeader>

            <div class="grid gap-3 sm:grid-cols-[1fr_auto_auto]" role="search">
                <label class="relative">
                    <span class="sr-only">Rechercher</span>
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <input
                        v-model="filters.q"
                        type="search"
                        placeholder="Rechercher par nom ou ville"
                        data-testid="establishment-search"
                        class="h-11 w-full rounded-md border border-input bg-card pr-3 pl-9 text-base outline-none focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 sm:text-sm"
                    />
                </label>
                <select
                    v-model="filters.status"
                    aria-label="Statut"
                    data-testid="establishment-status-filter"
                    class="h-11 rounded-md border border-input bg-card px-3 text-sm"
                >
                    <option value="">Tous les statuts</option>
                    <option value="active">Actifs</option>
                    <option value="inactive">Désactivés</option>
                </select>
                <select
                    v-model="filters.type"
                    aria-label="Type"
                    class="h-11 rounded-md border border-input bg-card px-3 text-sm"
                >
                    <option value="">Tous les types</option>
                    <option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }}</option>
                </select>
            </div>

            <EmptyState
                v-if="!establishments.length"
                :icon="Building2"
                :title="filters.q || filters.status || filters.type ? 'Aucun résultat' : 'Aucun établissement'"
                :description="
                    filters.q || filters.status || filters.type
                        ? 'Modifiez vos critères de recherche.'
                        : 'Créez votre premier établissement.'
                "
            />
            <ul v-else class="grid gap-3 md:grid-cols-2 xl:grid-cols-3" data-testid="establishment-list">
                <li v-for="establishment in establishments" :key="establishment.ulid">
                    <Card class="h-full gap-0 p-0 transition-shadow hover:shadow-md">
                        <Link
                            :href="`/app/etablissements/${establishment.ulid}`"
                            class="flex h-full flex-col gap-2 p-5"
                            :data-testid="`establishment-${establishment.ulid}`"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <span class="font-semibold text-foreground">{{ establishment.name }}</span>
                                <Badge v-if="establishment.is_active" class="bg-success text-white">Actif</Badge>
                                <Badge v-else variant="outline">Désactivé</Badge>
                            </div>
                            <span class="text-sm text-muted-foreground"
                                >{{ establishment.type }} · {{ establishment.city }}, {{ establishment.country }}</span
                            >
                            <span class="mt-auto flex flex-wrap gap-1 pt-2">
                                <Badge v-for="service in establishment.services" :key="service" variant="outline">{{
                                    service
                                }}</Badge>
                                <Badge v-if="establishment.is_current" variant="outline" class="border-brand text-brand"
                                    >Actif dans la barre</Badge
                                >
                            </span>
                        </Link>
                    </Card>
                </li>
            </ul>
        </div>
    </AppLayout>
</template>
