<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';

const recovery = ref(false);
const form = useForm({ code: '' });
</script>

<template>
    <AuthLayout
        title="Vérification en deux étapes"
        :description="
            recovery
                ? 'Saisissez l\'un de vos codes de secours (usage unique).'
                : 'Saisissez le code affiché par votre application d\'authentification.'
        "
    >
        <form class="flex flex-col gap-4" @submit.prevent="form.post('/super-admin/2fa')">
            <TextField
                id="code"
                v-model="form.code"
                :label="recovery ? 'Code de secours' : 'Code à 6 chiffres'"
                :inputmode="recovery ? 'text' : 'numeric'"
                autocomplete="one-time-code"
                required
                :error="form.errors.code"
            />
            <Button type="submit" size="lg" :disabled="form.processing" data-testid="totp-verify">Vérifier</Button>
            <button type="button" class="text-sm font-medium text-brand hover:underline" @click="recovery = !recovery">
                {{ recovery ? "Utiliser l'application d'authentification" : 'Utiliser un code de secours' }}
            </button>
        </form>
        <template #footer>
            <button type="button" class="hover:underline" @click="router.post('/deconnexion')">Se déconnecter</button>
        </template>
    </AuthLayout>
</template>
