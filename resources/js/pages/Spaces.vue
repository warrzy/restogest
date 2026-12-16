<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { ChefHat, ConciergeBell, Monitor, ShieldCheck, Store } from '@lucide/vue';

import AuthLayout from '@/layouts/AuthLayout.vue';

defineProps<{ spaces: { key: string; label: string; description: string; url: string }[] }>();
const icons = { platform: ShieldCheck, app: Store, pos: Monitor, waiter: ConciergeBell, kitchen: ChefHat } as Record<
    string,
    typeof Store
>;
</script>

<template>
    <AuthLayout
        title="Choisissez votre espace"
        description="Vous avez plusieurs responsabilités. Vous pourrez changer d'espace à tout moment."
    >
        <ul class="flex flex-col gap-3" data-testid="spaces">
            <li v-for="space in spaces" :key="space.key">
                <Link
                    :href="space.url"
                    class="flex items-center gap-4 rounded-xl border border-border p-4 transition-colors hover:border-brand hover:bg-brand-soft"
                    :data-testid="`space-${space.key}`"
                >
                    <span
                        class="flex size-11 shrink-0 items-center justify-center rounded-lg text-white"
                        :class="space.key === 'platform' ? 'bg-admin' : 'bg-brand-night'"
                    >
                        <component :is="icons[space.key] ?? Store" class="size-5" aria-hidden="true" />
                    </span>
                    <span
                        ><span class="block font-semibold">{{ space.label }}</span
                        ><span class="block text-sm text-muted-foreground">{{ space.description }}</span></span
                    >
                </Link>
            </li>
        </ul>
        <template #footer
            ><button type="button" class="hover:underline" @click="router.post('/deconnexion')">
                Se déconnecter
            </button></template
        >
    </AuthLayout>
</template>
