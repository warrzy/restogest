<script setup lang="ts">
import { computed } from 'vue';

import CheckboxField from '@/components/form/CheckboxField.vue';

/** Choix du rôle et des établissements (invitation et modification). */
const props = defineProps<{
    roles: { key: string; name: string; description: string | null; scope: string }[];
    establishmentOptions: { ulid: string; name: string; is_active: boolean }[];
    canGrantAll: boolean;
    errors: Record<string, string | undefined>;
}>();

const role = defineModel<string>('role', { required: true });
const allEstablishments = defineModel<boolean>('allEstablishments', { required: true });
const selected = defineModel<string[]>('selected', { required: true });

const selectedRole = computed(() => props.roles.find((r) => r.key === role.value));
const organizationWide = computed(() => selectedRole.value?.scope === 'organization');

function toggle(ulid: string, checked: boolean): void {
    selected.value = checked ? [...selected.value, ulid] : selected.value.filter((u) => u !== ulid);
}
</script>

<template>
    <fieldset class="flex flex-col gap-2">
        <legend class="mb-2 text-sm font-medium">Rôle <span class="text-destructive">*</span></legend>
        <label
            v-for="r in roles"
            :key="r.key"
            class="flex min-h-touch cursor-pointer items-start gap-3 rounded-md border border-border bg-card p-3 has-checked:border-brand has-checked:bg-brand-soft"
        >
            <input
                v-model="role"
                type="radio"
                name="role"
                :value="r.key"
                class="mt-1 size-4 accent-[var(--brand)]"
                :data-testid="`role-${r.key}`"
            />
            <span class="flex flex-col">
                <span class="text-sm font-medium">{{ r.name }}</span>
                <span class="text-xs text-muted-foreground">{{ r.description }}</span>
            </span>
        </label>
        <p v-if="errors.role" class="text-sm text-destructive" role="alert">{{ errors.role }}</p>
    </fieldset>

    <fieldset class="flex flex-col gap-2">
        <legend class="mb-2 text-sm font-medium">Établissements</legend>
        <p v-if="organizationWide" class="text-sm text-muted-foreground">
            Ce rôle donne accès à tous les établissements de l'organisation.
        </p>
        <template v-else>
            <CheckboxField
                v-if="canGrantAll"
                id="all_establishments"
                v-model="allEstablishments"
                label="Tous les établissements (y compris futurs)"
            />
            <div v-if="!allEstablishments" class="grid gap-2 sm:grid-cols-2">
                <label
                    v-for="e in establishmentOptions"
                    :key="e.ulid"
                    class="flex min-h-touch cursor-pointer items-center gap-3 rounded-md border border-border bg-card p-3 has-checked:border-brand has-checked:bg-brand-soft"
                >
                    <input
                        type="checkbox"
                        class="size-5 accent-[var(--brand)]"
                        :checked="selected.includes(e.ulid)"
                        :data-testid="`establishment-option-${e.name}`"
                        @change="toggle(e.ulid, ($event.target as HTMLInputElement).checked)"
                    />
                    <span class="text-sm"
                        >{{ e.name }}<span v-if="!e.is_active" class="text-muted-foreground"> (désactivé)</span></span
                    >
                </label>
            </div>
        </template>
        <p v-if="errors.establishments" class="text-sm text-destructive" role="alert">{{ errors.establishments }}</p>
    </fieldset>
</template>
