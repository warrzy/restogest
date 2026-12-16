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
    <div class="flex min-h-dvh bg-background">
        <!-- Panneau de marque (ordinateur) -->
        <aside
            class="relative hidden w-[38%] max-w-xl flex-col justify-between overflow-hidden bg-brand-night p-10 text-white lg:flex"
        >
            <Link href="/" aria-label="NABA RESTO — accueil"><AppLogo tone="dark" /></Link>
            <div class="max-w-sm">
                <p class="font-display text-3xl leading-tight font-bold text-balance">
                    La caisse, la salle et l'équipe de vos restaurants, au même endroit.
                </p>
                <p class="mt-4 text-sm leading-relaxed text-sidebar-foreground">
                    Pensé pour les restaurants, maquis et bars d'Afrique de l'Ouest : francs CFA, Mobile Money,
                    plusieurs établissements.
                </p>
            </div>
            <p class="text-xs text-sidebar-muted">Une solution ECOM TOUCH</p>
            <span class="absolute inset-x-0 bottom-0 h-2 weave" aria-hidden="true" />
        </aside>

        <div class="flex flex-1 flex-col items-center px-4 py-8 sm:justify-center sm:px-8">
            <Link href="/" aria-label="NABA RESTO — accueil" class="mb-8 lg:hidden"><AppLogo /></Link>
            <main class="w-full" :class="wide ? 'max-w-2xl' : 'max-w-md'">
                <h1
                    class="font-display text-2xl font-bold tracking-tight text-brand-night sm:text-3xl"
                    data-testid="page-title"
                >
                    {{ title }}
                </h1>
                <p v-if="description" class="mt-2 text-sm text-muted-foreground">{{ description }}</p>
                <div class="mt-8 rounded-xl border border-border bg-card p-6 sm:p-8">
                    <slot />
                </div>
                <div class="mt-6 text-center text-sm text-muted-foreground">
                    <slot name="footer" />
                </div>
            </main>
        </div>
    </div>
</template>
