<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { computed, watch } from 'vue';

import CheckboxField from '@/components/form/CheckboxField.vue';
import ImageField from '@/components/form/ImageField.vue';
import PhoneField from '@/components/form/PhoneField.vue';
import SelectField from '@/components/form/SelectField.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';
import type { FormOptions } from '@/types/global';

interface WizardData {
    organization: Record<string, string | null>;
    hasLogo: boolean;
    establishment: Record<string, string | null>;
    configuration: Record<string, boolean | string>;
}

const props = defineProps<{
    step: number;
    reachedStep: number;
    mode: 'first' | 'additional';
    data: WizardData;
    submissionId: string;
    options: FormOptions;
}>();

const steps = [
    { number: 1, label: 'Compte' },
    { number: 2, label: 'Organisation' },
    { number: 3, label: 'Établissement' },
    { number: 4, label: 'Configuration' },
    { number: 5, label: 'Confirmation' },
];

const org = computed(() => props.data.organization);
const est = computed(() => props.data.establishment);
const conf = computed(() => props.data.configuration);

const organizationDefaults = () => ({
    name: org.value.name ?? '',
    legal_name: org.value.legal_name ?? '',
    country_code: org.value.country_code ?? 'BF',
    city: org.value.city ?? '',
    address: org.value.address ?? '',
    phone: org.value.phone ?? '',
    email: org.value.email ?? '',
    logo: null as File | null,
});
const organizationForm = useForm(organizationDefaults());

const country = (code: string | null | undefined) => props.options.countries.find((c) => c.value === code);

const establishmentDefaults = () => ({
    name: est.value.name ?? '',
    type: est.value.type ?? 'restaurant',
    address: est.value.address ?? '',
    city: est.value.city ?? '',
    country_code: est.value.country_code ?? 'BF',
    currency: est.value.currency ?? country(est.value.country_code ?? 'BF')?.currency ?? 'XOF',
    timezone: est.value.timezone ?? country(est.value.country_code ?? 'BF')?.timezone ?? 'Africa/Ouagadougou',
    locale: est.value.locale ?? 'fr',
});
const establishmentForm = useForm(establishmentDefaults());

const configurationDefaults = () => ({
    offers_dine_in: (conf.value.offers_dine_in as boolean | undefined) ?? true,
    offers_takeaway: (conf.value.offers_takeaway as boolean | undefined) ?? false,
    offers_delivery: (conf.value.offers_delivery as boolean | undefined) ?? false,
    uses_table_management: (conf.value.uses_table_management as boolean | undefined) ?? false,
    uses_inventory: (conf.value.uses_inventory as boolean | undefined) ?? false,
    price_display: (conf.value.price_display as string | undefined) ?? 'ttc',
});
const configurationForm = useForm(configurationDefaults());

// L'assistant est un seul composant réutilisé d'une étape à l'autre : à chaque
// changement d'étape, les formulaires reprennent les données enregistrées
// (dont le pré-remplissage de l'établissement depuis l'organisation).
watch(
    () => props.step,
    () => {
        organizationForm.defaults(organizationDefaults()).reset();
        establishmentForm.defaults(establishmentDefaults()).reset();
        configurationForm.defaults(configurationDefaults()).reset();
        organizationForm.clearErrors();
        establishmentForm.clearErrors();
        configurationForm.clearErrors();
    },
);

const completeForm = useForm({ submission_id: props.submissionId });

function onCountryChange(): void {
    const selected = country(establishmentForm.country_code);
    if (selected) {
        establishmentForm.currency = selected.currency;
        establishmentForm.timezone = selected.timezone;
    }
}

const typeLabel = computed(
    () => props.options.establishmentTypes?.find((t) => t.value === est.value.type)?.label ?? est.value.type ?? '',
);
const yes = (v: unknown) => (v ? 'Oui' : 'Non');
</script>

<template>
    <AuthLayout
        :title="mode === 'additional' ? 'Nouvelle organisation' : 'Configurons votre restaurant'"
        :description="`Étape ${step} sur 5 — ${steps[step - 1]?.label}`"
        wide
    >
        <ol class="mb-8 grid grid-cols-5 gap-2" aria-label="Progression">
            <li v-for="s in steps" :key="s.number" class="flex flex-col items-center gap-1 text-center">
                <span
                    class="flex size-8 items-center justify-center rounded-full text-sm font-semibold"
                    :class="
                        s.number < step
                            ? 'bg-brand text-white'
                            : s.number === step
                              ? 'bg-brand-accent text-white'
                              : 'bg-muted text-muted-foreground'
                    "
                    :aria-current="s.number === step ? 'step' : undefined"
                >
                    <Check v-if="s.number < step" class="size-4" aria-hidden="true" />
                    <template v-else>{{ s.number }}</template>
                </span>
                <span class="hidden text-xs text-muted-foreground sm:block">{{ s.label }}</span>
            </li>
        </ol>

        <!-- Étape 2 : organisation -->
        <form
            v-if="step === 2"
            class="flex flex-col gap-4"
            novalidate
            @submit.prevent="organizationForm.post('/onboarding/etape/2', { forceFormData: true })"
        >
            <TextField
                id="name"
                v-model="organizationForm.name"
                label="Nom commercial"
                required
                :error="organizationForm.errors.name"
            />
            <TextField
                id="legal_name"
                v-model="organizationForm.legal_name"
                label="Raison sociale (facultatif)"
                :error="organizationForm.errors.legal_name"
            />
            <div class="grid gap-4 sm:grid-cols-2">
                <SelectField
                    id="country_code"
                    v-model="organizationForm.country_code"
                    label="Pays"
                    required
                    :options="options.countries"
                    :error="organizationForm.errors.country_code"
                />
                <TextField
                    id="city"
                    v-model="organizationForm.city"
                    label="Ville"
                    required
                    :error="organizationForm.errors.city"
                />
            </div>
            <TextField
                id="address"
                v-model="organizationForm.address"
                label="Adresse"
                required
                autocomplete="street-address"
                :error="organizationForm.errors.address"
            />
            <div class="grid gap-4 sm:grid-cols-2">
                <PhoneField
                    id="phone"
                    v-model="organizationForm.phone"
                    label="Téléphone professionnel"
                    required
                    :countries="options.countries"
                    :default-country="organizationForm.country_code"
                    :error="organizationForm.errors.phone"
                />
                <TextField
                    id="email"
                    v-model="organizationForm.email"
                    label="E-mail professionnel"
                    type="email"
                    required
                    :error="organizationForm.errors.email"
                />
            </div>
            <ImageField
                id="logo"
                v-model="organizationForm.logo"
                label="Logo (facultatif)"
                :error="organizationForm.errors.logo"
                :hint="
                    data.hasLogo ? 'Un logo est déjà enregistré ; choisissez-en un autre pour le remplacer.' : undefined
                "
            />
            <div class="flex justify-between gap-2 pt-2">
                <Button
                    v-if="mode === 'additional'"
                    type="button"
                    variant="ghost"
                    @click="router.post('/onboarding/abandonner')"
                    >Annuler</Button
                >
                <span v-else />
                <Button type="submit" size="lg" :disabled="organizationForm.processing" data-testid="step-next"
                    >Continuer</Button
                >
            </div>
        </form>

        <!-- Étape 3 : établissement -->
        <form
            v-else-if="step === 3"
            class="flex flex-col gap-4"
            novalidate
            @submit.prevent="establishmentForm.post('/onboarding/etape/3')"
        >
            <div class="grid gap-4 sm:grid-cols-2">
                <TextField
                    id="est_name"
                    v-model="establishmentForm.name"
                    label="Nom de l'établissement"
                    required
                    :error="establishmentForm.errors.name"
                />
                <SelectField
                    id="type"
                    v-model="establishmentForm.type"
                    label="Type d'établissement"
                    required
                    :options="options.establishmentTypes ?? []"
                    :error="establishmentForm.errors.type"
                />
            </div>
            <TextField
                id="est_address"
                v-model="establishmentForm.address"
                label="Adresse"
                required
                :error="establishmentForm.errors.address"
            />
            <div class="grid gap-4 sm:grid-cols-2">
                <TextField
                    id="est_city"
                    v-model="establishmentForm.city"
                    label="Ville"
                    required
                    :error="establishmentForm.errors.city"
                />
                <SelectField
                    id="est_country"
                    v-model="establishmentForm.country_code"
                    label="Pays"
                    required
                    :options="options.countries"
                    :error="establishmentForm.errors.country_code"
                    @change="onCountryChange"
                />
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <SelectField
                    id="currency"
                    v-model="establishmentForm.currency"
                    label="Devise"
                    required
                    :options="options.currencies"
                    :error="establishmentForm.errors.currency"
                />
                <SelectField
                    id="timezone"
                    v-model="establishmentForm.timezone"
                    label="Fuseau horaire"
                    required
                    :options="options.timezones"
                    :error="establishmentForm.errors.timezone"
                />
                <SelectField
                    id="locale"
                    v-model="establishmentForm.locale"
                    label="Langue"
                    required
                    :options="options.locales"
                    :error="establishmentForm.errors.locale"
                />
            </div>
            <div class="flex justify-between gap-2 pt-2">
                <Button as-child variant="outline"><Link href="/onboarding?etape=2">Retour</Link></Button>
                <Button type="submit" size="lg" :disabled="establishmentForm.processing" data-testid="step-next"
                    >Continuer</Button
                >
            </div>
        </form>

        <!-- Étape 4 : configuration -->
        <form
            v-else-if="step === 4"
            class="flex flex-col gap-4"
            novalidate
            @submit.prevent="configurationForm.post('/onboarding/etape/4')"
        >
            <fieldset class="flex flex-col gap-2">
                <legend class="mb-2 text-sm font-medium">Services proposés</legend>
                <CheckboxField
                    id="offers_dine_in"
                    v-model="configurationForm.offers_dine_in"
                    label="Service sur place"
                />
                <CheckboxField
                    id="offers_takeaway"
                    v-model="configurationForm.offers_takeaway"
                    label="Vente à emporter"
                />
                <CheckboxField id="offers_delivery" v-model="configurationForm.offers_delivery" label="Livraison" />
            </fieldset>
            <fieldset class="flex flex-col gap-2">
                <legend class="mb-2 text-sm font-medium">Fonctionnalités</legend>
                <CheckboxField
                    id="uses_table_management"
                    v-model="configurationForm.uses_table_management"
                    label="Gestion des tables"
                />
                <CheckboxField
                    id="uses_inventory"
                    v-model="configurationForm.uses_inventory"
                    label="Gestion des stocks"
                />
            </fieldset>
            <SelectField
                id="price_display"
                v-model="configurationForm.price_display"
                label="Affichage des prix"
                required
                :options="[
                    { value: 'ttc', label: 'Prix TTC (taxes comprises)' },
                    { value: 'ht', label: 'Prix HT (hors taxes)' },
                ]"
                :error="configurationForm.errors.price_display"
            />
            <div class="flex justify-between gap-2 pt-2">
                <Button as-child variant="outline"><Link href="/onboarding?etape=3">Retour</Link></Button>
                <Button type="submit" size="lg" :disabled="configurationForm.processing" data-testid="step-next"
                    >Continuer</Button
                >
            </div>
        </form>

        <!-- Étape 5 : récapitulatif -->
        <div v-else class="flex flex-col gap-5" data-testid="onboarding-summary">
            <section class="rounded-lg border border-border p-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Organisation</h2>
                    <Link href="/onboarding?etape=2" class="text-sm font-medium text-brand" data-testid="edit-step-2"
                        >Modifier</Link
                    >
                </div>
                <dl class="mt-2 grid gap-1 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-muted-foreground">Nom commercial</dt>
                        <dd>{{ org.name }}</dd>
                    </div>
                    <div v-if="org.legal_name">
                        <dt class="text-muted-foreground">Raison sociale</dt>
                        <dd>{{ org.legal_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Ville</dt>
                        <dd>{{ org.city }}, {{ country(org.country_code)?.label }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Contact</dt>
                        <dd>{{ org.phone }} · {{ org.email }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Logo</dt>
                        <dd>{{ data.hasLogo ? 'Oui' : 'Non' }}</dd>
                    </div>
                </dl>
            </section>
            <section class="rounded-lg border border-border p-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Premier établissement</h2>
                    <Link href="/onboarding?etape=3" class="text-sm font-medium text-brand">Modifier</Link>
                </div>
                <dl class="mt-2 grid gap-1 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-muted-foreground">Nom</dt>
                        <dd>{{ est.name }} ({{ typeLabel }})</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Adresse</dt>
                        <dd>{{ est.address }}, {{ est.city }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Devise, fuseau, langue</dt>
                        <dd>{{ est.currency }} · {{ est.timezone }} · {{ est.locale }}</dd>
                    </div>
                </dl>
            </section>
            <section class="rounded-lg border border-border p-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Configuration</h2>
                    <Link href="/onboarding?etape=4" class="text-sm font-medium text-brand">Modifier</Link>
                </div>
                <dl class="mt-2 grid gap-1 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="text-muted-foreground">Sur place</dt>
                        <dd>{{ yes(conf.offers_dine_in) }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">À emporter</dt>
                        <dd>{{ yes(conf.offers_takeaway) }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Livraison</dt>
                        <dd>{{ yes(conf.offers_delivery) }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Tables</dt>
                        <dd>{{ yes(conf.uses_table_management) }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Stocks</dt>
                        <dd>{{ yes(conf.uses_inventory) }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Prix</dt>
                        <dd>{{ conf.price_display === 'ht' ? 'HT' : 'TTC' }}</dd>
                    </div>
                </dl>
            </section>
            <p v-if="Object.keys(completeForm.errors).length" class="text-sm text-destructive" role="alert">
                Certaines informations sont incomplètes : revenez aux étapes précédentes pour les corriger.
            </p>
            <div class="flex justify-between gap-2">
                <Button as-child variant="outline"><Link href="/onboarding?etape=4">Retour</Link></Button>
                <Button
                    size="lg"
                    :disabled="completeForm.processing"
                    data-testid="onboarding-complete"
                    @click="completeForm.post('/onboarding/terminer')"
                >
                    {{ completeForm.processing ? 'Création en cours…' : 'Créer mon organisation' }}
                </Button>
            </div>
        </div>
    </AuthLayout>
</template>
