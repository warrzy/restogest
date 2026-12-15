<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';

import FlashMessages from '@/components/app/FlashMessages.vue';
import AppLogo from '@/components/AppLogo.vue';

withDefaults(defineProps<{ title: string; description?: string; wide?: boolean }>(), {
    wide: false,
    description: undefined,
});
</script>

<template>
    <Head :title="title" />
    <FlashMessages />
    <div class="flex min-h-dvh flex-col items-center bg-background px-4 py-8 sm:justify-center">
        <Link href="/" aria-label="RestoGest — accueil" class="mb-6"><AppLogo /></Link>
        <main
            class="w-full rounded-xl border border-border bg-card p-6 shadow-sm sm:p-8"
            :class="wide ? 'max-w-2xl' : 'max-w-md'"
        >
            <h1 class="text-xl font-semibold tracking-tight text-foreground" data-testid="page-title">{{ title }}</h1>
            <p v-if="description" class="mt-1 text-sm text-muted-foreground">{{ description }}</p>
            <div class="mt-6">
                <slot />
            </div>
        </main>
        <div class="mt-6 text-center text-sm text-muted-foreground">
            <slot name="footer" />
        </div>
    </div>
</template>
