<script setup lang="ts">
/** Indicateur chiffré compact : chiffre en Bricolage, libellé et précision. */
defineProps<{
    label: string;
    value: string | number;
    detail?: string;
    testid?: string;
    accent?: 'gold' | 'brand' | 'indigo' | 'danger';
}>();
</script>

<template>
    <div
        class="relative overflow-hidden rounded-lg border border-border bg-card px-4 pt-3 pb-3.5"
        :data-testid="testid"
    >
        <span
            class="absolute inset-y-0 left-0 w-1"
            :class="{
                'bg-brand-gold': accent === 'gold' || !accent,
                'bg-brand': accent === 'brand',
                'bg-brand-indigo': accent === 'indigo',
                'bg-destructive': accent === 'danger',
            }"
            aria-hidden="true"
        />
        <p class="text-xs font-medium text-muted-foreground">{{ label }}</p>
        <p class="mt-1 font-display text-3xl leading-none font-extrabold text-admin tabular-nums">{{ value }}</p>
        <p v-if="detail" class="mt-1.5 text-xs text-muted-foreground">{{ detail }}</p>
    </div>
</template>
