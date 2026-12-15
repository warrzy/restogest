<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';

import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';

const props = defineProps<{ token: string; email: string }>();

const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });

function submit(): void {
    form.post('/mot-de-passe/reinitialisation', { onFinish: () => form.reset('password', 'password_confirmation') });
}
</script>

<template>
    <AuthLayout title="Nouveau mot de passe">
        <form class="flex flex-col gap-4" novalidate @submit.prevent="submit">
            <TextField
                id="email"
                v-model="form.email"
                label="Adresse e-mail"
                type="email"
                autocomplete="email"
                required
                :error="form.errors.email"
            />
            <TextField
                id="password"
                v-model="form.password"
                label="Nouveau mot de passe"
                type="password"
                autocomplete="new-password"
                required
                :error="form.errors.password"
            />
            <TextField
                id="password_confirmation"
                v-model="form.password_confirmation"
                label="Confirmation"
                type="password"
                autocomplete="new-password"
                required
            />
            <Button type="submit" size="lg" :disabled="form.processing" data-testid="reset-submit">Enregistrer</Button>
        </form>
    </AuthLayout>
</template>
