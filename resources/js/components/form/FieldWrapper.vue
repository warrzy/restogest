<script setup lang="ts">
defineProps<{ id: string; label?: string; error?: string; hint?: string; required?: boolean }>();
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label v-if="label" :for="id" class="text-sm font-medium text-foreground">
            {{ label }}<span v-if="required" class="text-destructive" aria-hidden="true"> *</span>
        </label>
        <slot />
        <p v-if="hint && !error" :id="`${id}-hint`" class="text-xs text-muted-foreground">{{ hint }}</p>
        <p v-if="error" :id="`${id}-error`" class="text-sm text-destructive" role="alert">{{ error }}</p>
    </div>
</template>
