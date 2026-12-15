<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';

import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';

defineProps<{ status?: string | null }>();
const form = useForm({});
</script>

<template>
    <AuthLayout
        title="Confirmez votre adresse e-mail"
        description="Cliquez sur le lien que nous venons de vous envoyer pour confirmer votre adresse."
    >
        <div class="flex flex-col gap-3">
            <Button size="lg" :disabled="form.processing" @click="form.post('/email/verification/renvoyer')"
                >Renvoyer le lien</Button
            >
            <Link href="/app" class="text-center text-sm font-medium text-brand hover:underline"
                >Continuer vers mon espace</Link
            >
        </div>
    </AuthLayout>
</template>
