<script setup lang="ts" generic="T extends Record<string, unknown> | string">
import { ArrowDown, ArrowUp, Plus, Trash2 } from '@lucide/vue';

/**
 * Éditeur de liste ordonnable. Pour une liste d'objets, `fields` décrit les
 * champs ; pour une liste de chaînes, laisser `fields` vide.
 */
const props = withDefaults(
    defineProps<{
        id: string;
        legend: string;
        fields?: { key: string; label: string; type?: 'text' | 'textarea' | 'checkbox' | 'url'; hint?: string }[];
        blank: () => T;
        max?: number;
        errors?: Record<string, string>;
        addLabel?: string;
    }>(),
    { fields: () => [], max: 12, errors: () => ({}), addLabel: 'Ajouter' },
);
const items = defineModel<T[]>({ required: true });

function move(i: number, delta: number) {
    const next = [...items.value];
    const [item] = next.splice(i, 1);
    if (item !== undefined) {
        next.splice(i + delta, 0, item);
        items.value = next;
    }
}
function remove(i: number) {
    items.value = items.value.filter((_, n) => n !== i);
}
function set(i: number, key: string | null, value: unknown) {
    const next = [...items.value];
    next[i] = (key === null ? value : { ...(next[i] as Record<string, unknown>), [key]: value }) as T;
    items.value = next;
}
const err = (i: number, key?: string) => props.errors[`${props.id}.${i}${key ? `.${key}` : ''}`];
</script>

<template>
    <fieldset class="flex flex-col gap-2">
        <legend class="mb-1 text-sm font-semibold">{{ legend }}</legend>
        <div
            v-for="(item, i) in items"
            :key="i"
            class="flex gap-2 rounded-lg border border-border bg-background p-2.5"
            :data-testid="`${id}-item`"
        >
            <div class="flex flex-1 flex-col gap-2">
                <template v-if="fields.length">
                    <template v-for="field in fields" :key="field.key">
                        <label v-if="field.type === 'checkbox'" class="flex items-start gap-2 text-sm">
                            <input
                                type="checkbox"
                                class="mt-0.5 size-4 accent-[var(--brand)]"
                                :checked="Boolean((item as Record<string, unknown>)[field.key])"
                                @change="set(i, field.key, ($event.target as HTMLInputElement).checked)"
                            />
                            <span
                                >{{ field.label
                                }}<span v-if="field.hint" class="block text-xs text-muted-foreground">{{
                                    field.hint
                                }}</span></span
                            >
                        </label>
                        <label v-else class="text-xs font-medium text-muted-foreground">
                            {{ field.label }}
                            <textarea
                                v-if="field.type === 'textarea'"
                                :value="String((item as Record<string, unknown>)[field.key] ?? '')"
                                rows="3"
                                class="mt-1 w-full rounded-md border border-input bg-card px-2.5 py-1.5 text-sm text-foreground"
                                @input="set(i, field.key, ($event.target as HTMLTextAreaElement).value)"
                            />
                            <input
                                v-else
                                :value="String((item as Record<string, unknown>)[field.key] ?? '')"
                                class="mt-1 h-9 w-full rounded-md border border-input bg-card px-2.5 text-sm text-foreground"
                                @input="set(i, field.key, ($event.target as HTMLInputElement).value)"
                            />
                        </label>
                        <p v-if="err(i, field.key)" class="-mt-1 text-xs text-destructive">{{ err(i, field.key) }}</p>
                    </template>
                </template>
                <template v-else>
                    <input
                        :value="String(item)"
                        :aria-label="`${legend} ${i + 1}`"
                        class="h-9 w-full rounded-md border border-input bg-card px-2.5 text-sm"
                        @input="set(i, null, ($event.target as HTMLInputElement).value)"
                    />
                    <p v-if="err(i)" class="text-xs text-destructive">{{ err(i) }}</p>
                </template>
            </div>
            <div class="flex flex-col gap-1">
                <button
                    type="button"
                    class="rounded p-1 hover:bg-muted disabled:opacity-30"
                    :disabled="i === 0"
                    aria-label="Monter"
                    @click="move(i, -1)"
                >
                    <ArrowUp class="size-4" />
                </button>
                <button
                    type="button"
                    class="rounded p-1 hover:bg-muted disabled:opacity-30"
                    :disabled="i === items.length - 1"
                    aria-label="Descendre"
                    @click="move(i, 1)"
                >
                    <ArrowDown class="size-4" />
                </button>
                <button
                    type="button"
                    class="rounded p-1 text-destructive hover:bg-muted"
                    aria-label="Supprimer"
                    @click="remove(i)"
                >
                    <Trash2 class="size-4" />
                </button>
            </div>
        </div>
        <button
            v-if="items.length < max"
            type="button"
            class="flex items-center justify-center gap-1.5 rounded-lg border border-dashed border-border py-2 text-sm font-medium text-muted-foreground hover:border-admin/40 hover:text-foreground"
            @click="items = [...items, blank()]"
        >
            <Plus class="size-4" />{{ addLabel }}
        </button>
    </fieldset>
</template>
