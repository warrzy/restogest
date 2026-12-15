<script setup lang="ts">
withDefaults(defineProps<{ name: string; initials: string; url?: string | null; size?: 'sm' | 'md' | 'lg' }>(), {
    url: null,
    size: 'md',
});
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-brand-soft font-semibold text-brand"
        :class="{ 'size-8 text-xs': size === 'sm', 'size-10 text-sm': size === 'md', 'size-16 text-lg': size === 'lg' }"
    >
        <img v-if="url" :src="url" :alt="`Photo de ${name}`" class="size-full object-cover" />
        <span v-else aria-hidden="true">{{ initials }}</span>
    </span>
</template>
