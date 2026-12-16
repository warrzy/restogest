<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { ChevronLeft, Plus, Star, Trash2 } from '@lucide/vue';
import { ref } from 'vue';

import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';
import { CATEGORY_COLORS } from '@/lib/catalog';

interface Category {
    ulid: string;
    name: string;
    color: string;
    sort_order: number;
    is_active: boolean;
    products_count: number;
}
interface Tax {
    ulid: string;
    name: string;
    rate: string;
    label: string;
    is_active: boolean;
    is_default: boolean;
    used: boolean;
}
interface Group {
    ulid: string;
    name: string;
    min_select: number;
    max_select: number;
    options: { name: string; price: string }[];
}
const props = defineProps<{
    currency: string;
    colors: string[];
    categories: Category[];
    taxRates: Tax[];
    optionGroups: Group[];
    canManage: boolean;
    canManageTax: boolean;
}>();

const tab = ref<'categories' | 'taxes' | 'supplements'>('categories');
const unit = props.currency === 'XOF' || props.currency === 'XAF' ? 'F CFA' : props.currency;

const category = useForm({ name: '', color: 'emerald', sort_order: 0, is_active: true });
const tax = useForm({ name: '', rate: '', is_active: true, is_default: false });
const editingGroup = ref<string | null>(null);
const group = useForm({
    name: '',
    min_select: 0,
    max_select: 1,
    options: [{ name: '', price: '' }] as { name: string; price: string }[],
});

function saveCategory() {
    category.post('/app/catalogue/categories', { preserveScroll: true, onSuccess: () => category.reset() });
}
function toggleCategory(c: Category) {
    router.put(
        `/app/catalogue/categories/${c.ulid}`,
        { name: c.name, color: c.color, sort_order: c.sort_order, is_active: !c.is_active },
        { preserveScroll: true },
    );
}
function saveTax() {
    tax.post('/app/catalogue/taxes', { preserveScroll: true, onSuccess: () => tax.reset() });
}
function updateTax(t: Tax, patch: Partial<Tax>) {
    router.put(
        `/app/catalogue/taxes/${t.ulid}`,
        { name: t.name, rate: t.rate, is_active: t.is_active, is_default: t.is_default, ...patch },
        { preserveScroll: true },
    );
}
function editGroup(g: Group | null) {
    editingGroup.value = g?.ulid ?? 'new';
    group.defaults({
        name: g?.name ?? '',
        min_select: g?.min_select ?? 0,
        max_select: g?.max_select ?? 1,
        options: g ? g.options.map((o) => ({ ...o })) : [{ name: '', price: '' }],
    });
    group.reset();
}
function saveGroup() {
    const opts = { preserveScroll: true, onSuccess: () => (editingGroup.value = null) };
    if (editingGroup.value === 'new') {
        group.post('/app/catalogue/supplements', opts);
    } else {
        group.put(`/app/catalogue/supplements/${editingGroup.value}`, opts);
    }
}
const input = 'h-11 rounded-md border border-input bg-card px-3 text-sm';
</script>

<template>
    <AppLayout title="Réglages du catalogue">
        <Link
            href="/app/catalogue"
            class="mb-3 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
            ><ChevronLeft class="size-4" />Catalogue</Link
        >
        <div class="mb-4 flex gap-1 border-b border-border" role="tablist">
            <button
                v-for="[key, label] in [
                    ['categories', 'Catégories'],
                    ['taxes', 'Taux de taxe'],
                    ['supplements', 'Suppléments'],
                ] as const"
                :key="key"
                type="button"
                role="tab"
                :aria-selected="tab === key"
                class="-mb-px border-b-2 px-4 py-2.5 text-sm font-medium"
                :class="tab === key ? 'border-brand text-brand' : 'border-transparent text-muted-foreground'"
                :data-testid="`tab-${key}`"
                @click="tab = key"
            >
                {{ label }}
            </button>
        </div>

        <!-- Catégories -->
        <section v-if="tab === 'categories'" class="grid gap-4 lg:grid-cols-[1fr_22rem]">
            <ul
                class="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card"
                data-testid="categories"
            >
                <li v-for="c in categories" :key="c.ulid" class="flex min-h-14 items-center gap-3 px-4 py-2">
                    <span class="size-3 rounded-full" :class="CATEGORY_COLORS[c.color]?.dot" aria-hidden="true" />
                    <span class="flex-1"
                        ><span class="font-semibold" :class="c.is_active ? '' : 'text-muted-foreground line-through'">{{
                            c.name
                        }}</span
                        ><span class="block text-xs text-muted-foreground"
                            >{{ c.products_count }} produit(s)</span
                        ></span
                    >
                    <template v-if="canManage">
                        <Button size="sm" variant="outline" @click="toggleCategory(c)">{{
                            c.is_active ? 'Désactiver' : 'Activer'
                        }}</Button>
                        <button
                            v-if="!c.products_count"
                            type="button"
                            class="flex size-10 items-center justify-center rounded-md text-destructive hover:bg-muted"
                            :aria-label="`Supprimer ${c.name}`"
                            @click="router.delete(`/app/catalogue/categories/${c.ulid}`, { preserveScroll: true })"
                        >
                            <Trash2 class="size-4" />
                        </button>
                    </template>
                </li>
                <li v-if="!categories.length" class="px-4 py-8 text-center text-sm text-muted-foreground">
                    Aucune catégorie : commencez par « Entrées », « Plats », « Boissons »…
                </li>
            </ul>
            <form
                v-if="canManage"
                class="flex flex-col gap-3 self-start rounded-xl border border-border bg-card p-4"
                data-testid="category-form"
                @submit.prevent="saveCategory"
            >
                <h2 class="font-display text-lg font-bold">Nouvelle catégorie</h2>
                <label class="text-sm"
                    ><span class="font-medium">Nom</span
                    ><input
                        id="category_name"
                        v-model="category.name"
                        required
                        maxlength="80"
                        :class="input"
                        class="mt-1 w-full"
                /></label>
                <p v-if="category.errors.name" class="text-sm text-destructive">{{ category.errors.name }}</p>
                <fieldset>
                    <legend class="mb-1.5 text-sm font-medium">Couleur</legend>
                    <div class="flex flex-wrap gap-2">
                        <label
                            v-for="color in colors"
                            :key="color"
                            class="cursor-pointer"
                            :title="CATEGORY_COLORS[color]?.label"
                        >
                            <input v-model="category.color" type="radio" :value="color" class="peer sr-only" />
                            <span
                                class="block size-8 rounded-full ring-offset-2 peer-checked:ring-2 peer-checked:ring-foreground peer-focus-visible:ring-2 peer-focus-visible:ring-ring"
                                :class="CATEGORY_COLORS[color]?.dot"
                            />
                            <span class="sr-only">{{ CATEGORY_COLORS[color]?.label }}</span>
                        </label>
                    </div>
                </fieldset>
                <Button type="submit" :disabled="category.processing" data-testid="category-submit"
                    ><Plus />Ajouter la catégorie</Button
                >
            </form>
        </section>

        <!-- Taxes -->
        <section v-else-if="tab === 'taxes'" class="grid gap-4 lg:grid-cols-[1fr_22rem]">
            <div>
                <p class="mb-3 rounded-lg bg-status-info-soft p-3 text-sm text-status-info">
                    Aucun taux n'est prérempli : créez ceux qui s'appliquent à votre activité selon vos obligations.
                    NABA RESTO ne revendique aucune certification fiscale.
                </p>
                <ul
                    class="divide-y divide-border overflow-hidden rounded-xl border border-border bg-card"
                    data-testid="tax-rates"
                >
                    <li
                        v-for="t in taxRates"
                        :key="t.ulid"
                        class="flex min-h-14 flex-wrap items-center gap-3 px-4 py-2"
                    >
                        <span class="flex-1"
                            ><span
                                class="font-semibold"
                                :class="t.is_active ? '' : 'text-muted-foreground line-through'"
                                >{{ t.name }}</span
                            ><span class="block text-xs text-muted-foreground"
                                >{{ t.label }}<template v-if="t.is_default"> · taux par défaut</template></span
                            ></span
                        >
                        <template v-if="canManageTax">
                            <Button
                                v-if="!t.is_default && t.is_active"
                                size="sm"
                                variant="outline"
                                @click="updateTax(t, { is_default: true })"
                                ><Star />Par défaut</Button
                            >
                            <Button
                                size="sm"
                                variant="outline"
                                @click="updateTax(t, { is_active: !t.is_active, is_default: false })"
                                >{{ t.is_active ? 'Désactiver' : 'Activer' }}</Button
                            >
                            <button
                                v-if="!t.used"
                                type="button"
                                class="flex size-10 items-center justify-center rounded-md text-destructive hover:bg-muted"
                                :aria-label="`Supprimer ${t.name}`"
                                @click="router.delete(`/app/catalogue/taxes/${t.ulid}`, { preserveScroll: true })"
                            >
                                <Trash2 class="size-4" />
                            </button>
                        </template>
                    </li>
                    <li v-if="!taxRates.length" class="px-4 py-8 text-center text-sm text-muted-foreground">
                        Aucun taux de taxe.
                    </li>
                </ul>
            </div>
            <form
                v-if="canManageTax"
                class="flex flex-col gap-3 self-start rounded-xl border border-border bg-card p-4"
                data-testid="tax-form"
                @submit.prevent="saveTax"
            >
                <h2 class="font-display text-lg font-bold">Nouveau taux</h2>
                <label class="text-sm"
                    ><span class="font-medium">Nom</span
                    ><input
                        id="tax_name"
                        v-model="tax.name"
                        required
                        maxlength="60"
                        placeholder="Ex. TVA restauration"
                        :class="input"
                        class="mt-1 w-full"
                /></label>
                <p v-if="tax.errors.name" class="text-sm text-destructive">{{ tax.errors.name }}</p>
                <label class="text-sm"
                    ><span class="font-medium">Taux (%)</span
                    ><input
                        id="tax_rate"
                        v-model="tax.rate"
                        required
                        inputmode="decimal"
                        placeholder="Ex. 18 ou 5,5"
                        :class="input"
                        class="mt-1 w-full"
                /></label>
                <p v-if="tax.errors.rate" class="text-sm text-destructive">{{ tax.errors.rate }}</p>
                <label class="flex items-center gap-2 text-sm"
                    ><input v-model="tax.is_default" type="checkbox" class="size-5 accent-[var(--brand)]" />Taux par
                    défaut des nouveaux produits</label
                >
                <Button type="submit" :disabled="tax.processing" data-testid="tax-submit"
                    ><Plus />Ajouter le taux</Button
                >
            </form>
        </section>

        <!-- Suppléments -->
        <section v-else class="grid gap-4 lg:grid-cols-[1fr_26rem]">
            <ul class="flex flex-col gap-3" data-testid="option-groups">
                <li v-for="g in optionGroups" :key="g.ulid" class="rounded-xl border border-border bg-card p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold">{{ g.name }}</p>
                            <p class="text-xs text-muted-foreground">
                                {{ g.min_select === 0 ? 'Facultatif' : `Au moins ${g.min_select}` }} · jusqu'à
                                {{ g.max_select }} choix
                            </p>
                        </div>
                        <div v-if="canManage" class="flex gap-1">
                            <Button size="sm" variant="outline" @click="editGroup(g)">Modifier</Button>
                            <button
                                type="button"
                                class="flex size-9 items-center justify-center rounded-md text-destructive hover:bg-muted"
                                :aria-label="`Supprimer ${g.name}`"
                                @click="router.delete(`/app/catalogue/supplements/${g.ulid}`, { preserveScroll: true })"
                            >
                                <Trash2 class="size-4" />
                            </button>
                        </div>
                    </div>
                    <ul class="mt-2 flex flex-wrap gap-2 text-sm">
                        <li v-for="o in g.options" :key="o.name" class="rounded-full bg-muted px-3 py-1">
                            {{ o.name
                            }}<template v-if="o.price && o.price !== '0'"> · +{{ o.price }} {{ unit }}</template>
                        </li>
                    </ul>
                </li>
                <li
                    v-if="!optionGroups.length"
                    class="rounded-xl border border-dashed border-border px-4 py-8 text-center text-sm text-muted-foreground"
                >
                    Aucun groupe : par exemple « Accompagnement » (alloco, attiéké, frites) ou « Sauce ».
                </li>
                <li v-if="canManage && editingGroup === null">
                    <Button variant="outline" data-testid="group-new" @click="editGroup(null)"
                        ><Plus />Nouveau groupe de suppléments</Button
                    >
                </li>
            </ul>
            <form
                v-if="canManage && editingGroup !== null"
                class="flex flex-col gap-3 self-start rounded-xl border border-border bg-card p-4"
                data-testid="group-form"
                @submit.prevent="saveGroup"
            >
                <h2 class="font-display text-lg font-bold">
                    {{ editingGroup === 'new' ? 'Nouveau groupe' : 'Modifier le groupe' }}
                </h2>
                <label class="text-sm"
                    ><span class="font-medium">Nom</span
                    ><input
                        id="group_name"
                        v-model="group.name"
                        required
                        maxlength="80"
                        placeholder="Ex. Accompagnement"
                        :class="input"
                        class="mt-1 w-full"
                /></label>
                <div class="grid grid-cols-2 gap-3">
                    <label class="text-sm"
                        ><span class="font-medium">Choix minimum</span
                        ><input
                            v-model.number="group.min_select"
                            type="number"
                            min="0"
                            max="20"
                            :class="input"
                            class="mt-1 w-full"
                    /></label>
                    <label class="text-sm"
                        ><span class="font-medium">Choix maximum</span
                        ><input
                            v-model.number="group.max_select"
                            type="number"
                            min="1"
                            max="20"
                            :class="input"
                            class="mt-1 w-full"
                    /></label>
                </div>
                <p v-if="group.errors.max_select" class="text-sm text-destructive">{{ group.errors.max_select }}</p>
                <fieldset>
                    <legend class="mb-1.5 text-sm font-medium">Options</legend>
                    <div v-for="(o, i) in group.options" :key="i" class="mb-2 flex gap-2">
                        <input
                            v-model="o.name"
                            required
                            :aria-label="`Option ${i + 1}`"
                            placeholder="Ex. Alloco"
                            :class="input"
                            class="flex-1"
                        />
                        <input
                            v-model="o.price"
                            inputmode="numeric"
                            :aria-label="`Supplément de l'option ${i + 1}`"
                            :placeholder="`+ ${unit}`"
                            :class="input"
                            class="w-28"
                        />
                        <button
                            v-if="group.options.length > 1"
                            type="button"
                            class="flex size-11 items-center justify-center rounded-md text-destructive hover:bg-muted"
                            aria-label="Retirer l'option"
                            @click="group.options.splice(i, 1)"
                        >
                            <Trash2 class="size-4" />
                        </button>
                    </div>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        @click="group.options.push({ name: '', price: '' })"
                        ><Plus />Ajouter une option</Button
                    >
                </fieldset>
                <div class="flex gap-2">
                    <Button type="submit" :disabled="group.processing" data-testid="group-submit">Enregistrer</Button
                    ><Button type="button" variant="outline" @click="editingGroup = null">Annuler</Button>
                </div>
            </form>
        </section>
    </AppLayout>
</template>
