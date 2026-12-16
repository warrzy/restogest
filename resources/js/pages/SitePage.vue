<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

import AppLogo from '@/components/AppLogo.vue';

const props = defineProps<{
    site: { appearance: { brand_color: string; accent_color: string }; navigation: { footer_text: string | null } };
    page: { title: string; body: string; slug: string };
}>();
const paragraphs = computed(() =>
    props.page.body
        .split(/\n\s*\n/)
        .map((p) => p.trim())
        .filter(Boolean),
);
</script>

<template>
    <Head :title="page.title" />
    <div
        class="flex min-h-dvh flex-col bg-background"
        :style="{ '--brand-night': site.appearance.brand_color, '--brand-accent': site.appearance.accent_color }"
    >
        <header class="bg-brand-night">
            <div class="mx-auto flex h-topbar max-w-3xl items-center px-4">
                <Link href="/" aria-label="NABA RESTO — accueil"><AppLogo tone="dark" /></Link>
            </div>
        </header>
        <main class="mx-auto w-full max-w-3xl flex-1 px-4 py-12">
            <h1 class="font-display text-4xl font-bold tracking-tight text-brand-night" data-testid="page-title">
                {{ page.title }}
            </h1>
            <div class="mt-8 flex flex-col gap-4 leading-relaxed whitespace-pre-line">
                <p v-for="(p, i) in paragraphs" :key="i">{{ p }}</p>
            </div>
        </main>
        <footer class="relative bg-brand-night px-4 py-6 text-center text-sm text-sidebar-foreground">
            <span class="absolute inset-x-0 top-0 h-1.5 weave" aria-hidden="true" />{{ site.navigation.footer_text }}
        </footer>
    </div>
</template>
