<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';

import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';

defineProps<{ status?: string | null }>();

const form = useForm({ email: '' });
</script>

<template>
    <AuthLayout
        title="Mot de passe oublié"
        description="Indiquez votre adresse e-mail : nous vous enverrons un lien de réinitialisation."
    >
        <p v-if="status" class="mb-4 rounded-md bg-brand-soft px-3 py-2 text-sm text-brand" data-testid="status">
            {{ status }}
        </p>
        <form class="flex flex-col gap-4" novalidate @submit.prevent="form.post('/mot-de-passe/oubli')">
            <TextField
                id="email"
                v-model="form.email"
                label="Adresse e-mail"
                type="email"
                autocomplete="email"
                required
                :error="form.errors.email"
            />
            <Button type="submit" size="lg" :disabled="form.processing" data-testid="forgot-submit">
                {{ form.processing ? 'Envoi…' : 'Envoyer le lien' }}
            </Button>
        </form>
        <template #footer>
            <Link href="/connexion" class="font-medium text-brand hover:underline">Retour à la connexion</Link>
        </template>
    </AuthLayout>
</template>
