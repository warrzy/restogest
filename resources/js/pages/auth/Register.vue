<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';

import PhoneField from '@/components/form/PhoneField.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';
import type { CountryOption } from '@/types/global';

const props = defineProps<{
    invitedEmail: string | null;
    invitedOrganization: string | null;
    countries: CountryOption[];
}>();

const form = useForm({
    first_name: '',
    last_name: '',
    email: props.invitedEmail ?? '',
    phone: '',
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post('/inscription', { onFinish: () => form.reset('password', 'password_confirmation') });
}
</script>

<template>
    <AuthLayout title="Créer votre compte" description="Étape 1 sur 5 — vos informations personnelles.">
        <p v-if="invitedOrganization" class="mb-4 rounded-md bg-brand-soft px-3 py-2 text-sm text-brand">
            Vous rejoindrez « {{ invitedOrganization }} » après la création de votre compte.
        </p>
        <form class="flex flex-col gap-4" novalidate @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2">
                <TextField
                    id="first_name"
                    v-model="form.first_name"
                    label="Prénom"
                    autocomplete="given-name"
                    required
                    :error="form.errors.first_name"
                />
                <TextField
                    id="last_name"
                    v-model="form.last_name"
                    label="Nom"
                    autocomplete="family-name"
                    required
                    :error="form.errors.last_name"
                />
            </div>
            <TextField
                id="email"
                v-model="form.email"
                label="Adresse e-mail"
                type="email"
                autocomplete="email"
                inputmode="email"
                required
                :error="form.errors.email"
            />
            <PhoneField
                id="phone"
                v-model="form.phone"
                label="Téléphone"
                required
                :countries="countries"
                :error="form.errors.phone"
            />
            <TextField
                id="password"
                v-model="form.password"
                label="Mot de passe"
                type="password"
                autocomplete="new-password"
                required
                hint="8 caractères minimum, avec au moins une lettre et un chiffre."
                :error="form.errors.password"
            />
            <TextField
                id="password_confirmation"
                v-model="form.password_confirmation"
                label="Confirmation du mot de passe"
                type="password"
                autocomplete="new-password"
                required
            />
            <Button type="submit" size="lg" :disabled="form.processing" data-testid="register-submit">
                {{ form.processing ? 'Création…' : 'Créer mon compte' }}
            </Button>
        </form>
        <template #footer>
            Déjà inscrit ? <Link href="/connexion" class="font-medium text-brand hover:underline">Se connecter</Link>
        </template>
    </AuthLayout>
</template>
