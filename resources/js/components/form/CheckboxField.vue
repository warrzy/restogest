<script setup lang="ts">
defineProps<{ id: string; label: string; description?: string; disabled?: boolean }>();

const model = defineModel<boolean>({ default: false });
</script>

<template>
    <label
        :for="id"
        class="flex min-h-touch cursor-pointer items-start gap-3 rounded-md border border-border bg-card p-3 has-checked:border-brand has-checked:bg-brand-soft has-disabled:cursor-not-allowed has-disabled:opacity-60"
    >
        <input
            :id="id"
            v-model="model"
            :name="id"
            type="checkbox"
            :disabled="disabled"
            class="mt-0.5 size-5 shrink-0 accent-[var(--brand)]"
        />
        <span class="flex flex-col">
            <span class="text-sm font-medium text-foreground">{{ label }}</span>
            <span v-if="description" class="text-xs text-muted-foreground">{{ description }}</span>
        </span>
    </label>
</template>
