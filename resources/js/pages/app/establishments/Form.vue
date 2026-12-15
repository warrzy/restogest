<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';

import CheckboxField from '@/components/form/CheckboxField.vue';
import SelectField from '@/components/form/SelectField.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import type { FormOptions } from '@/types/global';

interface EstablishmentForm {
    ulid?: string;
    name: string;
    type: string;
    address: string;
    city: string;
    country_code: string;
    currency: string;
    timezone: string;
    locale: string;
    phone: string | null;
    offers_dine_in: boolean;
    offers_takeaway: boolean;
    offers_delivery: boolean;
    uses_table_management: boolean;
    uses_inventory: boolean;
    price_display: string;
}

const props = defineProps<{ establishment: EstablishmentForm; options: FormOptions }>();
const editing = Boolean(props.establishment.ulid);

const form = useForm({
    name: props.establishment.name,
    type: props.establishment.type,
    address: props.establishment.address,
    city: props.establishment.city,
    country_code: props.establishment.country_code,
    currency: props.establishment.currency,
    timezone: props.establishment.timezone,
    locale: props.establishment.locale,
    phone: props.establishment.phone ?? '',
    offers_dine_in: props.establishment.offers_dine_in,
    offers_takeaway: props.establishment.offers_takeaway,
    offers_delivery: props.establishment.offers_delivery,
    uses_table_management: props.establishment.uses_table_management,
    uses_inventory: props.establishment.uses_inventory,
    price_display: props.establishment.price_display,
});

function submit(): void {
    if (editing) {
        form.put(`/app/etablissements/${props.establishment.ulid}`);
    } else {
        form.post('/app/etablissements');
    }
}
const title = editing ? `Modifier « ${props.establishment.name} »` : 'Nouvel établissement';
</script>

<template>
    <AppLayout
        :title="title"
        :breadcrumbs="[
            { label: 'Établissements', href: '/app/etablissements' },
            { label: editing ? 'Modification' : 'Création' },
        ]"
    >
        <form class="flex max-w-3xl flex-col gap-6" novalidate @submit.prevent="submit">
            <Card>
                <CardHeader><CardTitle>Identité et localisation</CardTitle></CardHeader>
                <CardContent class="grid gap-4 sm:grid-cols-2">
                    <TextField id="name" v-model="form.name" label="Nom" required :error="form.errors.name" />
                    <SelectField
                        id="type"
                        v-model="form.type"
                        label="Type"
                        required
                        :options="options.establishmentTypes ?? []"
                        :error="form.errors.type"
                    />
                    <TextField
                        id="address"
                        v-model="form.address"
                        label="Adresse"
                        required
                        :error="form.errors.address"
                    />
                    <TextField id="city" v-model="form.city" label="Ville" required :error="form.errors.city" />
                    <SelectField
                        id="country_code"
                        v-model="form.country_code"
                        label="Pays"
                        required
                        :options="options.countries"
                        :error="form.errors.country_code"
                    />
                    <TextField
                        id="phone"
                        v-model="form.phone"
                        label="Téléphone (facultatif)"
                        type="tel"
                        placeholder="+226 70 12 34 56"
                        :error="form.errors.phone"
                    />
                    <SelectField
                        id="currency"
                        v-model="form.currency"
                        label="Devise"
                        required
                        :options="options.currencies"
                        :error="form.errors.currency"
                    />
                    <SelectField
                        id="timezone"
                        v-model="form.timezone"
                        label="Fuseau horaire"
                        required
                        :options="options.timezones"
                        :error="form.errors.timezone"
                    />
                    <SelectField
                        id="locale"
                        v-model="form.locale"
                        label="Langue"
                        required
                        :options="options.locales"
                        :error="form.errors.locale"
                    />
                </CardContent>
            </Card>
            <Card>
                <CardHeader><CardTitle>Services et configuration</CardTitle></CardHeader>
                <CardContent class="grid gap-3 sm:grid-cols-2">
                    <CheckboxField id="offers_dine_in" v-model="form.offers_dine_in" label="Service sur place" />
                    <CheckboxField id="offers_takeaway" v-model="form.offers_takeaway" label="Vente à emporter" />
                    <CheckboxField id="offers_delivery" v-model="form.offers_delivery" label="Livraison" />
                    <CheckboxField
                        id="uses_table_management"
                        v-model="form.uses_table_management"
                        label="Gestion des tables"
                    />
                    <CheckboxField id="uses_inventory" v-model="form.uses_inventory" label="Gestion des stocks" />
                    <SelectField
                        id="price_display"
                        v-model="form.price_display"
                        label="Affichage des prix"
                        :options="[
                            { value: 'ttc', label: 'TTC' },
                            { value: 'ht', label: 'HT' },
                        ]"
                    />
                </CardContent>
            </Card>
            <div class="flex gap-2">
                <Button type="submit" size="lg" :disabled="form.processing" data-testid="establishment-save">
                    {{ form.processing ? 'Enregistrement…' : editing ? 'Enregistrer' : "Créer l'établissement" }}
                </Button>
                <Button as-child variant="outline" size="lg"
                    ><Link :href="editing ? `/app/etablissements/${establishment.ulid}` : '/app/etablissements'"
                        >Annuler</Link
                    ></Button
                >
            </div>
        </form>
    </AppLayout>
</template>
