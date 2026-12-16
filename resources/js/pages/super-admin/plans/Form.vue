<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { ChevronLeft, TriangleAlert } from '@lucide/vue';

import CheckboxField from '@/components/form/CheckboxField.vue';
import SelectField from '@/components/form/SelectField.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import SuperAdminLayout from '@/layouts/SuperAdminLayout.vue';

interface Plan {
    ulid: string;
    code: string;
    name: string;
    description: string | null;
    currency: string;
    price_monthly: string;
    price_yearly: string;
    trial_days: number;
    limits: Record<string, number | null>;
    features: string[];
    is_active: boolean;
    is_public: boolean;
    sort_order: number;
    version: number;
    subscriptions_count: number;
}

const props = defineProps<{ plan: Plan | null; features: { value: string; label: string }[]; currencies: string[] }>();
const LIMITS = [
    ['max_establishments', 'Établissements'],
    ['max_users', 'Utilisateurs'],
    ['max_registers', 'Caisses'],
    ['max_products', 'Produits'],
    ['storage_mb', 'Stockage (Mo)'],
] as const;
type LimitKey = (typeof LIMITS)[number][0];

const p = props.plan;
type PlanData = Record<string, string | number | boolean | null | string[]>;
const form = useForm<PlanData>({
    code: p?.code ?? '',
    name: p?.name ?? '',
    description: p?.description ?? '',
    currency: p?.currency ?? 'XOF',
    price_monthly: p?.price_monthly ?? '',
    price_yearly: p?.price_yearly ?? '',
    trial_days: p?.trial_days ?? 14,
    features: [...(p?.features ?? [])],
    is_active: p?.is_active ?? true,
    is_public: p?.is_public ?? true,
    sort_order: p?.sort_order ?? 50,
    ...Object.fromEntries(
        LIMITS.flatMap(([k]) => [
            [k, p?.limits[k] ?? (p ? null : 1)],
            [`${k}_unlimited`, p ? p.limits[k] === null : false],
        ]),
    ),
} as PlanData);

function submit() {
    if (p) {
        form.put(`/super-admin/offres/${p.ulid}`);
    } else {
        form.post('/super-admin/offres');
    }
}
const errorOf = (k: string) => (form.errors as Record<string, string | undefined>)[k];
</script>

<template>
    <SuperAdminLayout
        :title="p ? `Modifier « ${p.name} »` : 'Nouvelle offre'"
        :subtitle="
            p
                ? `Version ${p.version} — l'enregistrement créera la version ${p.version + 1}.`
                : 'Les montants sont saisis en unités principales et stockés en entiers.'
        "
    >
        <template #breadcrumb>
            <Link
                href="/super-admin/offres"
                class="mb-1 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                ><ChevronLeft class="size-4" />Offres</Link
            >
        </template>
        <div
            v-if="p && p.subscriptions_count"
            class="mb-4 flex gap-3 rounded-lg bg-status-info-soft p-3 text-sm text-status-info"
        >
            <TriangleAlert class="size-5 shrink-0" aria-hidden="true" />
            <p>
                {{ p.subscriptions_count }} abonnement(s) en cours conserveront leurs conditions actuelles. Vous pourrez
                appliquer la nouvelle version contrat par contrat.
            </p>
        </div>
        <form class="grid gap-4 xl:grid-cols-3" data-testid="plan-form" @submit.prevent="submit">
            <section class="flex flex-col gap-4 rounded-xl border border-border bg-card p-4 xl:col-span-2">
                <div class="grid gap-4 sm:grid-cols-2">
                    <TextField id="name" v-model="form.name as string" label="Nom" required :error="errorOf('name')" />
                    <TextField
                        id="code"
                        v-model="form.code as string"
                        label="Code (identifiant stable)"
                        required
                        hint="Minuscules, chiffres et tirets bas."
                        :error="errorOf('code')"
                    />
                </div>
                <label class="text-sm"
                    ><span class="font-medium">Description</span
                    ><textarea
                        v-model="form.description as string"
                        rows="2"
                        maxlength="500"
                        class="mt-1.5 w-full rounded-md border border-input px-3 py-2"
                    />
                </label>
                <div class="grid gap-4 sm:grid-cols-4">
                    <SelectField
                        id="currency"
                        v-model="form.currency as string"
                        label="Devise"
                        :options="currencies"
                        required
                    />
                    <TextField
                        id="price_monthly"
                        v-model="form.price_monthly as string"
                        label="Prix mensuel"
                        inputmode="numeric"
                        placeholder="À définir"
                        :error="errorOf('price_monthly')"
                    />
                    <TextField
                        id="price_yearly"
                        v-model="form.price_yearly as string"
                        label="Prix annuel"
                        inputmode="numeric"
                        placeholder="À définir"
                        :error="errorOf('price_yearly')"
                    />
                    <TextField
                        id="trial_days"
                        v-model="form.trial_days as unknown as string"
                        label="Essai (jours)"
                        type="number"
                        required
                        :error="errorOf('trial_days')"
                    />
                </div>
                <p class="-mt-2 text-xs text-muted-foreground">
                    Laisser un prix vide le laisse « à définir » : aucun tarif commercial n'est fixé par défaut.
                </p>
                <fieldset>
                    <legend class="mb-2 text-sm font-semibold">Limites</legend>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div v-for="[key, label] in LIMITS" :key="key" class="rounded-lg border border-border p-3">
                            <label :for="key" class="text-sm font-medium">{{ label }}</label>
                            <div class="mt-1.5 flex items-center gap-3">
                                <input
                                    :id="key"
                                    v-model="form[key as LimitKey]"
                                    type="number"
                                    min="0"
                                    :disabled="Boolean(form[`${key}_unlimited`])"
                                    class="h-10 w-28 rounded-md border border-input px-2 disabled:opacity-40"
                                />
                                <label class="flex items-center gap-1.5 text-sm"
                                    ><input
                                        v-model="form[`${key}_unlimited`]"
                                        type="checkbox"
                                        class="size-4 accent-[var(--brand)]"
                                    />Illimité</label
                                >
                            </div>
                            <p v-if="errorOf(key)" class="mt-1 text-xs text-destructive">{{ errorOf(key) }}</p>
                        </div>
                    </div>
                </fieldset>
            </section>
            <section class="flex flex-col gap-4 rounded-xl border border-border bg-card p-4">
                <fieldset>
                    <legend class="mb-2 text-sm font-semibold">Fonctionnalités accessibles</legend>
                    <div class="flex flex-col gap-1">
                        <label
                            v-for="f in features"
                            :key="f.value"
                            class="flex items-center gap-2 rounded px-1 py-1 text-sm hover:bg-muted"
                        >
                            <input
                                v-model="form.features"
                                type="checkbox"
                                :value="f.value"
                                class="size-4 accent-[var(--brand)]"
                            />{{ f.label }}
                        </label>
                    </div>
                </fieldset>
                <CheckboxField
                    id="is_active"
                    v-model="form.is_active as boolean"
                    label="Offre active"
                    description="Peut être attribuée à une organisation."
                />
                <CheckboxField
                    id="is_public"
                    v-model="form.is_public as boolean"
                    label="Visible sur le site"
                    description="Affichée dans la section Tarifs."
                />
                <TextField
                    id="sort_order"
                    v-model="form.sort_order as unknown as string"
                    label="Ordre de présentation"
                    type="number"
                />
                <Button type="submit" size="lg" :disabled="form.processing" data-testid="plan-submit">{{
                    p ? 'Enregistrer une nouvelle version' : "Créer l'offre"
                }}</Button>
            </section>
        </form>
    </SuperAdminLayout>
</template>
