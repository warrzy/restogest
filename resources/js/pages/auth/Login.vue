<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';

import CheckboxField from '@/components/form/CheckboxField.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';

defineProps<{ status?: string | null; canResetPassword: boolean }>();

const form = useForm({ email: '', password: '', remember: false });

function submit(): void {
    form.post('/connexion', { onFinish: () => form.reset('password') });
}
</script>

<template>
    <AuthLayout title="Connexion" description="Accédez à votre espace de gestion NABA RESTO.">
        <p v-if="status" class="mb-4 rounded-md bg-brand-soft px-3 py-2 text-sm text-brand" data-testid="status">
            {{ status }}
        </p>
        <form class="flex flex-col gap-4" novalidate @submit.prevent="submit">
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
            <TextField
                id="password"
                v-model="form.password"
                label="Mot de passe"
                type="password"
                autocomplete="current-password"
                required
                :error="form.errors.password"
            />
            <CheckboxField id="remember" v-model="form.remember" label="Rester connecté sur cet appareil" />
            <Button type="submit" size="lg" :disabled="form.processing" data-testid="login-submit">
                {{ form.processing ? 'Connexion…' : 'Se connecter' }}
            </Button>
            <Link
                v-if="canResetPassword"
                href="/mot-de-passe/oubli"
                class="text-center text-sm font-medium text-brand hover:underline"
            >
                Mot de passe oublié ?
            </Link>
        </form>
        <template #footer>
            Pas encore de compte ?
            <Link href="/inscription" class="font-medium text-brand hover:underline">Créer un compte</Link>
        </template>
    </AuthLayout>
</template>
