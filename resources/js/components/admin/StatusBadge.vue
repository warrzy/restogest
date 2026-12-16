<script setup lang="ts">
import { computed } from 'vue';

import { toneOf, type Tone } from './statuses';

const props = defineProps<{ status?: string | null; tone?: Tone; label: string }>();

const classes: Record<Tone, string> = {
    success: 'bg-status-success-soft text-status-success',
    warning: 'bg-status-warning-soft text-status-warning',
    danger: 'bg-status-danger-soft text-status-danger',
    info: 'bg-status-info-soft text-status-info',
    neutral: 'bg-status-neutral-soft text-status-neutral',
};
const tone = computed(() => props.tone ?? toneOf(props.status));
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-semibold whitespace-nowrap"
        :class="classes[tone]"
        :data-status="props.status ?? tone"
    >
        <span class="size-1.5 rounded-full bg-current" aria-hidden="true" />{{ label }}
    </span>
</template>
