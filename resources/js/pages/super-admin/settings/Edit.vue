<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';

import CheckboxField from '@/components/form/CheckboxField.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import SuperAdminLayout from '@/layouts/SuperAdminLayout.vue';

const props = defineProps<{
    group: string;
    groups: { key: string; label: string }[];
    values: Record<string, unknown>;
    options: {
        currencies: string[];
        timezones: string[];
        plans: { code: string; name: string }[];
        connectors: { key: string; name: string; availability: string; enabled: boolean }[];
    };
}>();

const initial = JSON.parse(JSON.stringify(props.values)) as Record<
    string,
    string | number | boolean | null | string[] | Record<string, boolean>
>;
if (props.group === 'integrations') {
    initial.enabled = Object.fromEntries(props.options.connectors.map((c) => [c.key, c.enabled]));
}
if (props.group === 'localization') {
    initial.countries_text = (initial.countries as string[]).join(', ');
}
const form = useForm(initial);
const v = form as unknown as Record<string, unknown>;
const errs = form.errors as Record<string, string>;
const title = props.groups.find((g) => g.key === props.group)?.label ?? 'Paramètres';

function submit() {
    form.transform((data) => {
        if (props.group === 'localization') {
            const d = { ...data } as Record<string, unknown>;
            d.countries = String(d.countries_text ?? '')
                .split(',')
                .map((s) => s.trim().toUpperCase())
                .filter(Boolean);
            delete d.countries_text;
            return d;
        }
        return data;
    }).put(`/super-admin/parametres/${props.group}`, { preserveScroll: true });
}
const toggle = (list: string[], value: string) =>
    list.includes(value) ? list.filter((x) => x !== value) : [...list, value];
</script>

<template>
    <SuperAdminLayout title="Paramètres de la plateforme" :subtitle="title">
        <div class="grid gap-4 lg:grid-cols-[15rem_1fr]">
            <nav aria-label="Groupes de paramètres" class="min-w-0">
                <ul class="flex gap-1 overflow-x-auto pb-1 lg:flex-col">
                    <li v-for="g in groups" :key="g.key">
                        <Link
                            :href="`/super-admin/parametres/${g.key}`"
                            class="block rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap"
                            :class="group === g.key ? 'bg-admin text-white' : 'hover:bg-muted'"
                            >{{ g.label }}</Link
                        >
                    </li>
                    <li>
                        <Link
                            href="/super-admin/emails"
                            class="block rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap hover:bg-muted"
                            >SMTP</Link
                        >
                    </li>
                </ul>
            </nav>
            <form
                class="flex max-w-3xl flex-col gap-4 rounded-xl border border-border bg-card p-4"
                :data-testid="`settings-${group}`"
                @submit.prevent="submit"
            >
                <template v-if="group === 'identity'">
                    <TextField
                        id="name"
                        v-model="v.name as string"
                        label="Nom de la plateforme"
                        required
                        :error="errs.name"
                    />
                    <TextField id="publisher" v-model="v.publisher as string" label="Éditeur" required />
                    <div class="grid gap-3 sm:grid-cols-2">
                        <TextField
                            id="support_email"
                            v-model="v.support_email as string"
                            label="E-mail du support"
                            type="email"
                            :error="errs.support_email"
                        />
                        <TextField
                            id="support_phone"
                            v-model="v.support_phone as string"
                            label="Téléphone du support"
                        />
                    </div>
                </template>
                <template v-else-if="group === 'commercial'">
                    <label class="text-sm"
                        ><span class="font-medium">Devise par défaut</span
                        ><select
                            v-model="v.default_currency"
                            class="mt-1.5 h-11 w-full rounded-md border border-input px-2"
                        >
                            <option v-for="c in options.currencies" :key="c" :value="c">{{ c }}</option>
                        </select></label
                    >
                    <TextField
                        id="grace_days"
                        v-model="v.grace_days as string"
                        label="Délai de grâce avant expiration (jours)"
                        type="number"
                        required
                        hint="Après une fin d'essai ou de période non renouvelée."
                        :error="errs.grace_days"
                    />
                </template>
                <template v-else-if="group === 'localization'">
                    <TextField
                        id="countries_text"
                        v-model="v.countries_text as string"
                        label="Pays actifs (codes ISO, séparés par des virgules)"
                        required
                        :error="errs.countries"
                    />
                    <fieldset>
                        <legend class="mb-1.5 text-sm font-semibold">Devises proposées</legend>
                        <div class="flex flex-wrap gap-3">
                            <label v-for="c in options.currencies" :key="c" class="flex items-center gap-1.5 text-sm"
                                ><input
                                    type="checkbox"
                                    :checked="(v.currencies as string[]).includes(c)"
                                    class="size-4 accent-[var(--brand)]"
                                    @change="v.currencies = toggle(v.currencies as string[], c)"
                                />{{ c }}</label
                            >
                        </div>
                    </fieldset>
                    <fieldset>
                        <legend class="mb-1.5 text-sm font-semibold">Langues</legend>
                        <label class="flex items-center gap-1.5 text-sm"
                            ><input type="checkbox" checked disabled class="size-4" />Français (active)</label
                        >
                        <p class="mt-1 text-xs text-muted-foreground">
                            Anglais : prévu (interface non traduite à ce jour).
                        </p>
                    </fieldset>
                    <label class="text-sm"
                        ><span class="font-medium">Fuseau horaire par défaut</span
                        ><select
                            v-model="v.default_timezone"
                            class="mt-1.5 h-11 w-full rounded-md border border-input px-2"
                        >
                            <option v-for="t in options.timezones" :key="t" :value="t">{{ t }}</option>
                        </select></label
                    >
                </template>
                <template v-else-if="group === 'registration'">
                    <CheckboxField
                        id="open"
                        v-model="v.open as boolean"
                        label="Inscriptions ouvertes"
                        description="Fermées : seules les personnes invitées peuvent créer un compte."
                    />
                    <label class="text-sm"
                        ><span class="font-medium">Offre attribuée à la création d'une organisation</span
                        ><select
                            v-model="v.default_plan_code"
                            class="mt-1.5 h-11 w-full rounded-md border border-input px-2"
                        >
                            <option :value="null">Aucune</option>
                            <option v-for="p in options.plans" :key="p.code" :value="p.code">{{ p.name }}</option>
                        </select></label
                    >
                    <TextField
                        id="trial_days"
                        v-model="v.trial_days as string"
                        label="Durée d'essai (jours)"
                        type="number"
                        required
                        :error="errs.trial_days"
                    />
                </template>
                <template v-else-if="group === 'security'">
                    <CheckboxField
                        id="platform_two_factor"
                        :model-value="true"
                        label="Double authentification obligatoire pour les administrateurs"
                        description="Non désactivable."
                        disabled
                    />
                    <TextField
                        id="password_min_length"
                        v-model="v.password_min_length as string"
                        label="Longueur minimale des mots de passe"
                        type="number"
                        required
                        hint="8 minimum."
                        :error="errs.password_min_length"
                    />
                </template>
                <template v-else-if="group === 'notifications'">
                    <TextField
                        id="alert_email"
                        v-model="v.alert_email as string"
                        label="Adresse d'alerte de l'équipe"
                        type="email"
                        :error="errs.alert_email"
                    />
                    <CheckboxField
                        id="notify_new_organization"
                        v-model="v.notify_new_organization as boolean"
                        label="Signaler les nouvelles organisations"
                    />
                    <CheckboxField
                        id="notify_failed_mail"
                        v-model="v.notify_failed_mail as boolean"
                        label="Signaler les e-mails en échec"
                    />
                    <TextField
                        id="trial_reminder_days"
                        v-model="v.trial_reminder_days as string"
                        label="Rappel de fin d'essai (jours avant)"
                        type="number"
                        required
                    />
                </template>
                <template v-else-if="group === 'integrations'">
                    <p class="text-sm text-muted-foreground">
                        Activation globale des connecteurs. Un connecteur désactivé ne peut plus être configuré par
                        aucune entreprise.
                    </p>
                    <label
                        v-for="c in options.connectors.filter((x) => x.availability === 'available')"
                        :key="c.key"
                        class="flex items-center justify-between rounded-lg border border-border px-3 py-2 text-sm"
                    >
                        <span class="font-medium">{{ c.name }}</span>
                        <input
                            v-model="(v.enabled as Record<string, boolean>)[c.key]"
                            type="checkbox"
                            class="size-5 accent-[var(--brand)]"
                        />
                    </label>
                </template>
                <template v-else-if="group === 'maintenance'">
                    <div
                        v-if="values.enabled"
                        class="flex gap-2 rounded-lg bg-status-warning-soft p-3 text-sm text-status-warning"
                    >
                        <TriangleAlert class="size-5 shrink-0" />Maintenance active depuis
                        {{ new Date(String(values.started_at)).toLocaleString('fr-FR') }}.
                    </div>
                    <CheckboxField
                        id="enabled"
                        v-model="v.enabled as boolean"
                        label="Activer le mode maintenance"
                        description="Le site et les espaces restaurateurs affichent la page de maintenance. Connexion et /super-admin restent accessibles aux administrateurs."
                    />
                    <label class="text-sm"
                        ><span class="font-medium">Message affiché</span
                        ><textarea
                            v-model="v.message as string"
                            rows="3"
                            maxlength="300"
                            class="mt-1.5 w-full rounded-md border border-input px-3 py-2"
                        />
                    </label>
                </template>
                <Button type="submit" class="self-start" :disabled="form.processing" data-testid="settings-save"
                    >Enregistrer</Button
                >
            </form>
        </div>
    </SuperAdminLayout>
</template>
