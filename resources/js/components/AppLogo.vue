<script setup lang="ts">
import { UtensilsCrossed } from '@lucide/vue';

withDefaults(defineProps<{ showName?: boolean }>(), { showName: true });
</script>

<template>
    <span class="inline-flex items-center gap-2.5">
        <span
            class="relative flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand text-white"
            aria-hidden="true"
        >
            <UtensilsCrossed class="size-5" :stroke-width="2.25" />
            <span class="absolute -top-0.5 -right-0.5 size-2.5 rounded-full bg-brand-accent ring-2 ring-white" />
        </span>
        <span v-if="showName" class="text-lg font-semibold tracking-tight text-foreground">
            Resto<span class="text-brand">Gest</span>
        </span>
    </span>
</template>
