<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';

defineProps<{ icon: LucideIcon; title: string; description?: string }>();
</script>

<template>
    <div
        class="flex flex-col items-center justify-center gap-3 rounded-lg border border-dashed border-input px-6 py-10 text-center"
    >
        <span class="flex size-12 items-center justify-center rounded-full bg-brand-soft text-brand" aria-hidden="true">
            <component :is="icon" class="size-6" />
        </span>
        <p class="font-medium text-foreground">{{ title }}</p>
        <p v-if="description" class="max-w-md text-sm text-muted-foreground">{{ description }}</p>
        <slot />
    </div>
</template>
