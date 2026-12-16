<script setup lang="ts">
import { UtensilsCrossed } from '@lucide/vue';

/**
 * Logo NABA RESTO : pictogramme couverts sur émeraude, liseré tissé,
 * logotype en Bricolage Grotesque. tone="dark" pour les fonds sombres.
 */
withDefaults(defineProps<{ showName?: boolean; tone?: 'light' | 'dark' }>(), { showName: true, tone: 'light' });
</script>

<template>
    <span class="inline-flex items-center gap-2.5">
        <span
            class="relative flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-lg text-white"
            :class="tone === 'dark' ? 'bg-brand' : 'bg-brand-night'"
            aria-hidden="true"
        >
            <UtensilsCrossed class="mb-1 size-5" :stroke-width="2.25" />
            <span class="absolute inset-x-0 bottom-0 h-1.5 weave" />
        </span>
        <span
            v-if="showName"
            class="font-display text-lg leading-none font-extrabold tracking-tight"
            :class="tone === 'dark' ? 'text-white' : 'text-brand-night'"
        >
            NABA<span class="ml-1 font-medium" :class="tone === 'dark' ? 'text-brand-gold' : 'text-brand-accent'"
                >RESTO</span
            >
        </span>
    </span>
</template>
