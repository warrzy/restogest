<script setup lang="ts">
import { ImageUp } from '@lucide/vue';
import { onBeforeUnmount, ref } from 'vue';

import FieldWrapper from './FieldWrapper.vue';

const props = defineProps<{ id: string; label: string; error?: string; currentUrl?: string | null; hint?: string }>();
const model = defineModel<File | null>({ default: null });

const preview = ref<string | null>(props.currentUrl ?? null);

function onChange(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    model.value = file;
    if (preview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(preview.value);
    }
    preview.value = file ? URL.createObjectURL(file) : (props.currentUrl ?? null);
}

onBeforeUnmount(() => {
    if (preview.value?.startsWith('blob:')) {
        URL.revokeObjectURL(preview.value);
    }
});
</script>

<template>
    <FieldWrapper :id="id" :label="label" :error="error" :hint="hint ?? 'JPG, PNG ou WebP, 2 Mo maximum.'">
        <div class="flex min-w-0 flex-wrap items-center gap-4">
            <span
                class="flex size-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted"
            >
                <img v-if="preview" :src="preview" alt="" class="size-full object-cover" />
                <ImageUp v-else class="size-6 text-muted-foreground" aria-hidden="true" />
            </span>
            <input
                :id="id"
                :name="id"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="max-w-full min-w-0 text-sm file:mr-3 file:h-10 file:cursor-pointer file:rounded-md file:border-0 file:bg-secondary file:px-4 file:font-medium file:text-secondary-foreground"
                @change="onChange"
            />
        </div>
    </FieldWrapper>
</template>
