<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

import SelectField from '@/components/form/SelectField.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import type { FormOptions } from '@/types/global';

const props = defineProps<{
    settings: { default_currency: string; default_timezone: string; default_locale: string };
    canUpdate: boolean;
    options: FormOptions;
}>();

const form = useForm({ ...props.settings });
</script>

<template>
    <AppLayout title="Paramètres" :breadcrumbs="[{ label: 'Paramètres' }]">
        <Card class="max-w-2xl">
            <CardHeader>
                <CardTitle>Valeurs par défaut</CardTitle>
                <CardDescription
                    >Proposées lors de la création d'un nouvel établissement. Chaque établissement conserve ses propres
                    réglages.</CardDescription
                >
            </CardHeader>
            <CardContent>
                <form
                    class="flex flex-col gap-4"
                    @submit.prevent="form.put('/app/parametres', { preserveScroll: true })"
                >
                    <fieldset :disabled="!canUpdate" class="flex flex-col gap-4">
                        <SelectField
                            id="default_currency"
                            v-model="form.default_currency"
                            label="Devise"
                            :options="options.currencies"
                            :error="form.errors.default_currency"
                        />
                        <SelectField
                            id="default_timezone"
                            v-model="form.default_timezone"
                            label="Fuseau horaire"
                            :options="options.timezones"
                            :error="form.errors.default_timezone"
                        />
                        <SelectField
                            id="default_locale"
                            v-model="form.default_locale"
                            label="Langue"
                            :options="options.locales"
                            :error="form.errors.default_locale"
                        />
                        <Button
                            v-if="canUpdate"
                            type="submit"
                            class="self-start"
                            :disabled="form.processing"
                            data-testid="settings-save"
                            >Enregistrer</Button
                        >
                    </fieldset>
                </form>
            </CardContent>
        </Card>
    </AppLayout>
</template>
