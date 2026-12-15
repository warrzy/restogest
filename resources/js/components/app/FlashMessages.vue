<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, X } from '@lucide/vue';
import { ref, watch } from 'vue';

/** Messages de confirmation et d'erreur transmis par le serveur (flash). */
const page = usePage();
const visible = ref<{ type: 'success' | 'error'; text: string } | null>(null);
let timer: ReturnType<typeof setTimeout> | undefined;

watch(
    () => [page.props.flash?.success, page.props.flash?.error],
    ([success, error]) => {
        const text = error ?? success;
        if (!text) {
            return;
        }
        visible.value = { type: error ? 'error' : 'success', text };
        clearTimeout(timer);
        timer = setTimeout(() => (visible.value = null), 6000);
    },
    { immediate: true },
);
</script>

<template>
    <div class="pointer-events-none fixed inset-x-0 top-3 z-[60] flex justify-center px-4" aria-live="polite">
        <div
            v-if="visible"
            :data-testid="`flash-${visible.type}`"
            :role="visible.type === 'error' ? 'alert' : 'status'"
            class="pointer-events-auto flex max-w-lg items-start gap-3 rounded-lg border px-4 py-3 text-sm shadow-md"
            :class="
                visible.type === 'error'
                    ? 'border-destructive/30 bg-card text-destructive'
                    : 'border-success/30 bg-card text-foreground'
            "
        >
            <CircleAlert v-if="visible.type === 'error'" class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <CircleCheck v-else class="mt-0.5 size-5 shrink-0 text-success" aria-hidden="true" />
            <span class="flex-1">{{ visible.text }}</span>
            <button
                type="button"
                class="text-muted-foreground hover:text-foreground"
                aria-label="Fermer"
                @click="visible = null"
            >
                <X class="size-4" />
            </button>
        </div>
    </div>
</template>
