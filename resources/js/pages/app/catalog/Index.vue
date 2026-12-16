<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { Download, Plus, Search, Settings2, Upload, UtensilsCrossed } from '@lucide/vue';
import { reactive, ref, watch } from 'vue';

import Pagination from '@/components/admin/Pagination.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { CATEGORY_COLORS } from '@/lib/catalog';
import { formatMoney } from '@/lib/format';
import type { Paginated } from '@/types/global';

interface Row {
    ulid: string;
    name: string;
    sku: string | null;
    price_minor: number;
    currency: string;
    is_available: boolean;
    variants_count: number;
    category: { name: string; color: string };
    tax: string | null;
}
const props = defineProps<{
    products: Paginated<Row>;
    categories: { ulid: string; name: string; color: string; is_active: boolean; count: number }[];
    filters: Record<string, string | undefined>;
    quota: { label: string; limit: number | null; usage: number; over: boolean };
    canManage: boolean;
    importErrors: string[];
}>();

const f = reactive({
    q: props.filters.q ?? '',
    categorie: props.filters.categorie ?? '',
    disponibilite: props.filters.disponibilite ?? '',
});
let timer: ReturnType<typeof setTimeout> | undefined;
watch(f, () => {
    clearTimeout(timer);
    timer = setTimeout(
        () =>
            router.get('/app/catalogue', Object.fromEntries(Object.entries(f).filter(([, v]) => v)), {
                preserveState: true,
                replace: true,
                preserveScroll: true,
            }),
        250,
    );
});
const importForm = useForm<{ file: File | null }>({ file: null });
const fileInput = ref<HTMLInputElement | null>(null);
function pickFile(event: Event) {
    importForm.file = (event.target as HTMLInputElement).files?.[0] ?? null;
    if (importForm.file) {
        importForm.post('/app/catalogue/import', {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => importForm.reset(),
        });
    }
}
const total = props.categories.reduce((s, c) => s + c.count, 0);
</script>

<template>
    <AppLayout title="Catalogue">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-muted-foreground" data-testid="product-quota">
                {{ quota.usage }} produit(s)<template v-if="quota.limit !== null">
                    sur {{ quota.limit }} autorisés par votre offre</template
                >
                <span v-if="quota.over" class="font-semibold text-destructive">
                    — limite dépassée : aucune création possible.</span
                >
            </p>
            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline"
                    ><Link href="/app/catalogue/reglages"><Settings2 />Catégories, taxes et suppléments</Link></Button
                >
                <template v-if="canManage">
                    <Button as-child variant="outline"
                        ><a href="/app/catalogue/export" data-testid="catalog-export"><Download />Exporter</a></Button
                    >
                    <Button variant="outline" :disabled="importForm.processing" @click="fileInput?.click()"
                        ><Upload />Importer (CSV)</Button
                    >
                    <input
                        ref="fileInput"
                        type="file"
                        accept=".csv,text/csv"
                        class="hidden"
                        data-testid="catalog-import-input"
                        @change="pickFile"
                    />
                    <Button as-child
                        ><Link href="/app/catalogue/produits/nouveau" data-testid="product-create"
                            ><Plus />Nouveau produit</Link
                        ></Button
                    >
                </template>
            </div>
        </div>

        <div
            v-if="importErrors.length"
            class="mb-4 rounded-lg border border-destructive/30 bg-status-danger-soft p-3 text-sm text-status-danger"
            data-testid="import-errors"
        >
            <p class="font-semibold">Import refusé — corrigez le fichier puis réessayez :</p>
            <ul class="mt-1 list-disc pl-5">
                <li v-for="e in importErrors" :key="e">{{ e }}</li>
            </ul>
        </div>

        <div class="grid gap-4 lg:grid-cols-[15rem_1fr]">
            <nav aria-label="Catégories" class="min-w-0">
                <ul class="flex gap-1 overflow-x-auto pb-1 lg:flex-col">
                    <li>
                        <button
                            type="button"
                            class="flex w-full items-center justify-between gap-2 rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap"
                            :class="f.categorie === '' ? 'bg-brand-soft text-brand' : 'hover:bg-muted'"
                            @click="f.categorie = ''"
                        >
                            Tous les produits <span class="text-muted-foreground tabular-nums">{{ total }}</span>
                        </button>
                    </li>
                    <li v-for="c in categories" :key="c.ulid">
                        <button
                            type="button"
                            class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap"
                            :class="f.categorie === c.ulid ? 'bg-brand-soft text-brand' : 'hover:bg-muted'"
                            @click="f.categorie = c.ulid"
                        >
                            <span
                                class="size-2.5 shrink-0 rounded-full"
                                :class="CATEGORY_COLORS[c.color]?.dot"
                                aria-hidden="true"
                            />
                            <span
                                class="flex-1 text-left"
                                :class="c.is_active ? '' : 'text-muted-foreground line-through'"
                                >{{ c.name }}</span
                            >
                            <span class="text-muted-foreground tabular-nums">{{ c.count }}</span>
                        </button>
                    </li>
                </ul>
            </nav>

            <div class="min-w-0">
                <div class="mb-3 flex flex-wrap gap-2" role="search">
                    <label class="relative min-w-48 flex-1">
                        <span class="sr-only">Rechercher</span>
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <input
                            v-model="f.q"
                            type="search"
                            placeholder="Nom ou référence…"
                            class="h-11 w-full rounded-lg border border-input bg-card pr-3 pl-9 text-sm"
                            data-testid="catalog-search"
                        />
                    </label>
                    <select
                        v-model="f.disponibilite"
                        class="h-11 rounded-lg border border-input bg-card px-2.5 text-sm"
                        aria-label="Disponibilité"
                    >
                        <option value="">Toutes disponibilités</option>
                        <option value="oui">En vente</option>
                        <option value="non">Indisponibles</option>
                    </select>
                </div>

                <EmptyState
                    v-if="!products.data.length && !categories.length"
                    :icon="UtensilsCrossed"
                    title="Votre carte est vide"
                    description="Créez d'abord vos catégories (Entrées, Plats, Boissons…) et vos taux de taxe, puis ajoutez vos produits."
                >
                    <Button as-child><Link href="/app/catalogue/reglages">Créer mes catégories</Link></Button>
                </EmptyState>
                <div v-else class="overflow-hidden rounded-xl border border-border bg-card">
                    <ul class="divide-y divide-border" data-testid="products">
                        <li v-for="p in products.data" :key="p.ulid">
                            <component
                                :is="canManage ? Link : 'div'"
                                :href="canManage ? `/app/catalogue/produits/${p.ulid}` : undefined"
                                class="flex min-h-14 items-center gap-3 px-4 py-2.5"
                                :class="canManage ? 'hover:bg-muted/50' : ''"
                            >
                                <span
                                    class="size-2.5 shrink-0 rounded-full"
                                    :class="CATEGORY_COLORS[p.category.color]?.dot"
                                    aria-hidden="true"
                                />
                                <span class="min-w-0 flex-1">
                                    <span
                                        class="block truncate font-semibold"
                                        :class="p.is_available ? '' : 'text-muted-foreground'"
                                        >{{ p.name }}</span
                                    >
                                    <span class="block truncate text-xs text-muted-foreground"
                                        >{{ p.category.name }}<template v-if="p.sku"> · {{ p.sku }}</template
                                        ><template v-if="p.variants_count">
                                            · {{ p.variants_count }} variante(s)</template
                                        ><template v-if="p.tax"> · {{ p.tax }}</template></span
                                    >
                                </span>
                                <span
                                    v-if="!p.is_available"
                                    class="rounded-full bg-status-neutral-soft px-2 py-0.5 text-xs font-semibold text-status-neutral"
                                    >Indisponible</span
                                >
                                <span class="font-display text-lg font-bold tabular-nums">{{
                                    formatMoney(p.price_minor, p.currency)
                                }}</span>
                            </component>
                        </li>
                    </ul>
                    <p v-if="!products.data.length" class="px-4 py-10 text-center text-sm text-muted-foreground">
                        Aucun produit ne correspond.
                    </p>
                </div>
                <div class="mt-3">
                    <Pagination
                        :links="products.links"
                        :from="products.from"
                        :to="products.to"
                        :total="products.total"
                    />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
