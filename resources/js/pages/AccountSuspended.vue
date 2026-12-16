<script setup lang="ts">
import { router } from '@inertiajs/vue3';

import AuthLayout from '@/layouts/AuthLayout.vue';
import { formatDate } from '@/lib/format';

defineProps<{ organizations: { name: string; since: string | null }[] }>();
</script>

<template>
    <AuthLayout
        title="Accès suspendu"
        description="L'accès à l'espace de gestion de votre organisation est temporairement suspendu."
    >
        <ul class="flex flex-col gap-2 text-sm" data-testid="suspended-organizations">
            <li
                v-for="o in organizations"
                :key="o.name"
                class="rounded-lg bg-status-danger-soft px-3 py-2 text-status-danger"
            >
                <span class="font-semibold">{{ o.name }}</span> — suspendue le {{ formatDate(o.since) }}
            </li>
        </ul>
        <p class="mt-4 text-sm">
            Vos données sont conservées intégralement. Contactez l'équipe NABA RESTO pour connaître le motif et rétablir
            l'accès.
        </p>
        <template #footer
            ><button type="button" class="hover:underline" @click="router.post('/deconnexion')">
                Se déconnecter
            </button></template
        >
    </AuthLayout>
</template>
