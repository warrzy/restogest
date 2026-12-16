<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { ChevronLeft, Plus, Trash2 } from '@lucide/vue';

import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import CheckboxField from '@/components/form/CheckboxField.vue';
import SelectField from '@/components/form/SelectField.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';

interface Product {
    ulid: string;
    name: string;
    description: string | null;
    sku: string | null;
    category: string;
    tax_rate: string | null;
    price: string;
    is_available: boolean;
    sort_order: number;
    variants: { name: string; price: string }[];
    option_groups: string[];
}
type Opt = { value: string; label: string };
const props = defineProps<{
    product: Product | null;
    currency: string;
    categories: Opt[];
    taxRates: (Opt & { default: boolean })[];
    optionGroups: Opt[];
}>();

const p = props.product;
const form = useForm({
    name: p?.name ?? '',
    description: p?.description ?? '',
    sku: p?.sku ?? '',
    category: p?.category ?? props.categories[0]?.value ?? '',
    tax_rate: p?.tax_rate ?? props.taxRates.find((t) => t.default)?.value ?? '',
    price: p?.price ?? '',
    is_available: p?.is_available ?? true,
    sort_order: p?.sort_order ?? 0,
    variants: p?.variants ?? ([] as { name: string; price: string }[]),
    option_groups: p?.option_groups ?? ([] as string[]),
});
function submit() {
    form.transform((d) => ({ ...d, tax_rate: d.tax_rate || null }));
    if (p) {
        form.put(`/app/catalogue/produits/${p.ulid}`);
    } else {
        form.post('/app/catalogue/produits');
    }
}
const errorOf = (k: string) => (form.errors as Record<string, string | undefined>)[k];
const unit = props.currency === 'XOF' || props.currency === 'XAF' ? 'F CFA' : props.currency;
</script>

<template>
    <AppLayout :title="p ? p.name : 'Nouveau produit'">
        <Link
            href="/app/catalogue"
            class="mb-3 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
            ><ChevronLeft class="size-4" />Catalogue</Link
        >
        <p v-if="!categories.length" class="mb-4 rounded-lg bg-status-warning-soft p-3 text-sm text-status-warning">
            Créez d'abord une catégorie dans
            <Link href="/app/catalogue/reglages" class="font-semibold underline">Catégories, taxes et suppléments</Link
            >.
        </p>
        <form class="grid gap-4 xl:grid-cols-3" data-testid="product-form" @submit.prevent="submit">
            <section class="flex flex-col gap-4 rounded-xl border border-border bg-card p-4 sm:p-6 xl:col-span-2">
                <div class="grid gap-4 sm:grid-cols-[1fr_12rem]">
                    <TextField
                        id="name"
                        v-model="form.name"
                        label="Nom du produit"
                        required
                        :error="form.errors.name"
                    />
                    <TextField id="sku" v-model="form.sku" label="Référence (facultative)" :error="form.errors.sku" />
                </div>
                <label class="text-sm"
                    ><span class="font-medium">Description</span
                    ><textarea
                        v-model="form.description"
                        rows="2"
                        maxlength="1000"
                        class="mt-1.5 w-full rounded-md border border-input px-3 py-2"
                    />
                </label>
                <div class="grid gap-4 sm:grid-cols-3">
                    <SelectField
                        id="category"
                        v-model="form.category"
                        label="Catégorie"
                        :options="categories"
                        required
                        :error="form.errors.category"
                    />
                    <TextField
                        id="price"
                        v-model="form.price"
                        :label="`Prix (${unit})`"
                        inputmode="numeric"
                        required
                        :error="form.errors.price"
                    />
                    <SelectField
                        id="tax_rate"
                        v-model="form.tax_rate"
                        label="Taux de taxe"
                        :options="[{ value: '', label: 'Aucun' }, ...taxRates]"
                        :error="form.errors.tax_rate"
                    />
                </div>
                <fieldset>
                    <legend class="mb-1 text-sm font-semibold">Variantes (tailles, formats…)</legend>
                    <p class="mb-2 text-xs text-muted-foreground">
                        Chaque variante a son propre prix de vente. Laissez vide pour un produit simple.
                    </p>
                    <div
                        v-for="(v, i) in form.variants"
                        :key="i"
                        class="mb-2 flex items-start gap-2"
                        data-testid="variant-row"
                    >
                        <input
                            v-model="v.name"
                            :aria-label="`Nom de la variante ${i + 1}`"
                            placeholder="Ex. Grande"
                            class="h-11 flex-1 rounded-md border border-input px-3 text-sm"
                        />
                        <input
                            v-model="v.price"
                            :aria-label="`Prix de la variante ${i + 1}`"
                            inputmode="numeric"
                            :placeholder="unit"
                            class="h-11 w-32 rounded-md border border-input px-3 text-sm"
                        />
                        <button
                            type="button"
                            class="flex size-11 items-center justify-center rounded-md text-destructive hover:bg-muted"
                            aria-label="Retirer la variante"
                            @click="form.variants.splice(i, 1)"
                        >
                            <Trash2 class="size-4" />
                        </button>
                    </div>
                    <p
                        v-for="(e, k) in form.errors"
                        v-show="String(k).startsWith('variants.')"
                        :key="k"
                        class="text-xs text-destructive"
                    >
                        {{ e }}
                    </p>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        data-testid="variant-add"
                        @click="form.variants.push({ name: '', price: '' })"
                        ><Plus />Ajouter une variante</Button
                    >
                </fieldset>
            </section>
            <section class="flex flex-col gap-4 rounded-xl border border-border bg-card p-4 sm:p-6">
                <CheckboxField
                    id="is_available"
                    v-model="form.is_available"
                    label="En vente"
                    description="Décochez pour retirer temporairement le produit (rupture, saison)."
                />
                <fieldset>
                    <legend class="mb-1.5 text-sm font-semibold">Suppléments proposés</legend>
                    <p v-if="!optionGroups.length" class="text-xs text-muted-foreground">
                        Aucun groupe de suppléments. Créez-en dans les réglages du catalogue.
                    </p>
                    <label v-for="g in optionGroups" :key="g.value" class="flex min-h-10 items-center gap-2 text-sm">
                        <input
                            v-model="form.option_groups"
                            type="checkbox"
                            :value="g.value"
                            class="size-5 accent-[var(--brand)]"
                        />{{ g.label }}
                    </label>
                </fieldset>
                <TextField
                    id="sort_order"
                    v-model="form.sort_order as unknown as string"
                    label="Ordre d'affichage"
                    type="number"
                />
                <p v-if="errorOf('name') && !form.name" class="text-sm text-destructive">{{ errorOf('name') }}</p>
                <Button
                    type="submit"
                    size="lg"
                    :disabled="form.processing || !categories.length"
                    data-testid="product-submit"
                    >{{ p ? 'Enregistrer' : 'Créer le produit' }}</Button
                >
                <ConfirmDialog
                    v-if="p"
                    title="Supprimer ce produit ?"
                    description="Le produit est retiré du catalogue. Cette action est journalisée."
                    confirm-label="Supprimer"
                    destructive
                    @confirm="router.delete(`/app/catalogue/produits/${p.ulid}`)"
                >
                    <Button type="button" variant="outline" class="text-destructive">Supprimer</Button>
                </ConfirmDialog>
            </section>
        </form>
    </AppLayout>
</template>
