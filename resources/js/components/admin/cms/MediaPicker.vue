<script setup lang="ts">
import { ImageOff } from '@lucide/vue';

defineProps<{ label: string; media: { ulid: string; url: string; name: string }[]; id: string }>();
const model = defineModel<string | null>({ default: null });
</script>

<template>
    <fieldset>
        <legend class="mb-1.5 text-sm font-semibold">{{ label }}</legend>
        <div class="flex flex-wrap gap-2" role="radiogroup" :aria-label="label">
            <button
                type="button"
                role="radio"
                :aria-checked="model === null"
                class="flex size-16 items-center justify-center rounded-lg border-2 text-muted-foreground"
                :class="model === null ? 'border-brand-gold' : 'border-border'"
                @click="model = null"
            >
                <ImageOff class="size-5" /><span class="sr-only">Aucune image</span>
            </button>
            <button
                v-for="m in media"
                :key="m.ulid"
                type="button"
                role="radio"
                :aria-checked="model === m.ulid"
                :title="m.name"
                class="size-16 overflow-hidden rounded-lg border-2 bg-muted"
                :class="model === m.ulid ? 'border-brand-gold' : 'border-border'"
                :data-testid="`${id}-${m.ulid}`"
                @click="model = m.ulid"
            >
                <img :src="m.url" :alt="m.name" class="size-full object-contain" />
            </button>
        </div>
        <p v-if="!media.length" class="mt-1 text-xs text-muted-foreground">
            Ajoutez d'abord des images dans « Médias ».
        </p>
    </fieldset>
</template>
