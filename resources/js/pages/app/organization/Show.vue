<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { Building2, Users } from '@lucide/vue';

import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import ImageField from '@/components/form/ImageField.vue';
import SelectField from '@/components/form/SelectField.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import type { FormOptions } from '@/types/global';

interface Organization {
    ulid: string;
    name: string;
    legal_name: string | null;
    legal_form: string | null;
    rccm: string | null;
    tax_id: string | null;
    country_code: string;
    country: string;
    city: string;
    address: string;
    phone: string | null;
    email: string | null;
    logo_url: string | null;
}

const props = defineProps<{
    organization: Organization;
    stats: { establishments: number; members: number };
    audit: { id: number; action: string; user: string | null; at: string }[] | null;
    can: { update: boolean; archive: boolean };
    options: FormOptions;
}>();

const form = useForm({
    name: props.organization.name,
    legal_name: props.organization.legal_name ?? '',
    legal_form: props.organization.legal_form ?? '',
    rccm: props.organization.rccm ?? '',
    tax_id: props.organization.tax_id ?? '',
    country_code: props.organization.country_code,
    city: props.organization.city,
    address: props.organization.address,
    phone: props.organization.phone ?? '',
    email: props.organization.email ?? '',
});
const logoForm = useForm({ logo: null as File | null });
const archiveForm = useForm({ confirmation: '' });

const actions: Record<string, string> = {
    'auth.login': 'Connexion',
    'auth.logout': 'Déconnexion',
    'organization.created': 'Organisation créée',
    'organization.updated': 'Organisation modifiée',
    'organization.settings_updated': 'Paramètres modifiés',
    'establishment.created': 'Établissement créé',
    'establishment.updated': 'Établissement modifié',
    'establishment.activated': 'Établissement activé',
    'establishment.deactivated': 'Établissement désactivé',
    'establishment.hours_updated': 'Horaires modifiés',
    'invitation.sent': 'Invitation envoyée',
    'invitation.resent': 'Invitation renvoyée',
    'invitation.revoked': 'Invitation annulée',
    'invitation.accepted': 'Invitation acceptée',
    'membership.updated': 'Accès modifiés',
    'membership.deactivated': 'Collaborateur désactivé',
    'membership.reactivated': 'Collaborateur réactivé',
    'membership.assigned': 'Affectation ajoutée',
    'membership.unassigned': 'Affectation retirée',
};
const formatDate = (iso: string) => new Date(iso).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' });
</script>

<template>
    <AppLayout title="Organisation" :breadcrumbs="[{ label: 'Organisation' }]">
        <div class="grid gap-6 lg:grid-cols-3">
            <Card class="lg:col-span-2">
                <CardHeader>
                    <CardTitle>Informations</CardTitle>
                    <CardDescription
                        >Les identifiants légaux sont facultatifs et dépendent de votre pays.</CardDescription
                    >
                </CardHeader>
                <CardContent>
                    <form
                        class="flex flex-col gap-4"
                        novalidate
                        @submit.prevent="form.put('/app/organisation', { preserveScroll: true })"
                    >
                        <fieldset :disabled="!can.update" class="flex flex-col gap-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <TextField
                                    id="name"
                                    v-model="form.name"
                                    label="Nom commercial"
                                    required
                                    :error="form.errors.name"
                                />
                                <TextField
                                    id="legal_name"
                                    v-model="form.legal_name"
                                    label="Raison sociale"
                                    :error="form.errors.legal_name"
                                />
                                <TextField
                                    id="legal_form"
                                    v-model="form.legal_form"
                                    label="Forme juridique"
                                    placeholder="SARL, SA, entreprise individuelle…"
                                    :error="form.errors.legal_form"
                                />
                                <TextField id="rccm" v-model="form.rccm" label="RCCM" :error="form.errors.rccm" />
                                <TextField
                                    id="tax_id"
                                    v-model="form.tax_id"
                                    label="Identifiant fiscal (IFU, NIF…)"
                                    :error="form.errors.tax_id"
                                />
                                <SelectField
                                    id="country_code"
                                    v-model="form.country_code"
                                    label="Pays"
                                    required
                                    :options="options.countries"
                                    :error="form.errors.country_code"
                                />
                                <TextField
                                    id="city"
                                    v-model="form.city"
                                    label="Ville"
                                    required
                                    :error="form.errors.city"
                                />
                                <TextField
                                    id="address"
                                    v-model="form.address"
                                    label="Adresse"
                                    required
                                    :error="form.errors.address"
                                />
                                <TextField
                                    id="phone"
                                    v-model="form.phone"
                                    label="Téléphone professionnel"
                                    type="tel"
                                    required
                                    :error="form.errors.phone"
                                />
                                <TextField
                                    id="email"
                                    v-model="form.email"
                                    label="E-mail professionnel"
                                    type="email"
                                    required
                                    :error="form.errors.email"
                                />
                            </div>
                            <Button
                                v-if="can.update"
                                type="submit"
                                class="self-start"
                                :disabled="form.processing"
                                data-testid="organization-save"
                                >Enregistrer</Button
                            >
                        </fieldset>
                    </form>
                </CardContent>
            </Card>

            <div class="flex flex-col gap-6">
                <Card>
                    <CardHeader><CardTitle>En bref</CardTitle></CardHeader>
                    <CardContent class="flex flex-col gap-3 text-sm">
                        <Link href="/app/etablissements" class="flex items-center gap-2 hover:underline"
                            ><Building2 class="size-4 text-brand" /> {{ stats.establishments }} établissement(s)</Link
                        >
                        <Link href="/app/collaborateurs" class="flex items-center gap-2 hover:underline"
                            ><Users class="size-4 text-brand" /> {{ stats.members }} collaborateur(s) actif(s)</Link
                        >
                    </CardContent>
                </Card>
                <Card v-if="can.update">
                    <CardHeader><CardTitle>Logo</CardTitle></CardHeader>
                    <CardContent>
                        <form
                            class="flex flex-col gap-3"
                            @submit.prevent="
                                logoForm.post('/app/organisation/logo', {
                                    forceFormData: true,
                                    preserveScroll: true,
                                    onSuccess: () => logoForm.reset(),
                                })
                            "
                        >
                            <ImageField
                                id="logo"
                                v-model="logoForm.logo"
                                label="Logo de l'organisation"
                                :current-url="organization.logo_url"
                                :error="logoForm.errors.logo"
                            />
                            <div class="flex gap-2">
                                <Button type="submit" :disabled="!logoForm.logo || logoForm.processing"
                                    >Téléverser</Button
                                >
                                <Button
                                    v-if="organization.logo_url"
                                    type="button"
                                    variant="outline"
                                    @click="router.delete('/app/organisation/logo', { preserveScroll: true })"
                                    >Retirer</Button
                                >
                            </div>
                        </form>
                    </CardContent>
                </Card>
                <Card v-if="can.archive" class="border-destructive/30">
                    <CardHeader>
                        <CardTitle class="text-destructive">Archiver l'organisation</CardTitle>
                        <CardDescription
                            >L'organisation et ses établissements deviennent inaccessibles pour tous ses membres. Les
                            données sont conservées.</CardDescription
                        >
                    </CardHeader>
                    <CardContent>
                        <ConfirmDialog
                            title="Archiver l'organisation ?"
                            :description="`Saisissez « ${organization.name} » pour confirmer.`"
                            confirm-label="Archiver"
                            destructive
                            :processing="archiveForm.processing"
                            @confirm="archiveForm.post('/app/organisation/archiver')"
                        >
                            <Button variant="destructive" data-testid="archive-open">Archiver…</Button>
                            <template #body>
                                <div class="mt-4">
                                    <TextField
                                        id="confirmation"
                                        v-model="archiveForm.confirmation"
                                        label="Nom de l'organisation"
                                    />
                                </div>
                            </template>
                        </ConfirmDialog>
                        <p v-if="archiveForm.errors.confirmation" class="mt-2 text-sm text-destructive" role="alert">
                            {{ archiveForm.errors.confirmation }}
                        </p>
                    </CardContent>
                </Card>
            </div>

            <Card v-if="audit" class="lg:col-span-3" data-testid="audit-log">
                <CardHeader
                    ><CardTitle>Activité récente</CardTitle
                    ><CardDescription>Journal d'audit (15 derniers événements).</CardDescription></CardHeader
                >
                <CardContent>
                    <p v-if="!audit.length" class="text-sm text-muted-foreground">Aucun événement.</p>
                    <ul v-else class="divide-y divide-border text-sm">
                        <li v-for="entry in audit" :key="entry.id" class="flex flex-wrap justify-between gap-2 py-2">
                            <span
                                >{{ actions[entry.action] ?? entry.action
                                }}<span v-if="entry.user" class="text-muted-foreground"> — {{ entry.user }}</span></span
                            >
                            <time class="text-muted-foreground" :datetime="entry.at">{{ formatDate(entry.at) }}</time>
                        </li>
                    </ul>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>
