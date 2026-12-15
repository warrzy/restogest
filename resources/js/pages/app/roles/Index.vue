<script setup lang="ts">
import { Check, Minus } from '@lucide/vue';
import { computed } from 'vue';

import PageHeader from '@/components/app/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';

const props = defineProps<{
    roles: { key: string; name: string; description: string | null; scope: string; permissions: string[] }[];
    permissions: { key: string; label: string; group: string; available: boolean }[];
    currentRole: string;
}>();

const groups = computed(() => {
    const map = new Map<string, typeof props.permissions>();
    for (const p of props.permissions) {
        map.set(p.group, [...(map.get(p.group) ?? []), p]);
    }
    return [...map.entries()];
});
</script>

<template>
    <AppLayout title="Rôles et permissions" :breadcrumbs="[{ label: 'Rôles et permissions' }]">
        <div class="flex flex-col gap-5">
            <PageHeader
                title="Matrice des permissions"
                description="Rôles système. Un rôle ne peut attribuer que des rôles de niveau inférieur. Les permissions des modules à venir sont déjà définies."
            />
            <Card class="overflow-x-auto p-0" data-testid="permission-matrix">
                <table class="w-full min-w-[56rem] text-sm">
                    <caption class="sr-only">
                        Permissions par rôle
                    </caption>
                    <thead class="sticky top-0 bg-muted">
                        <tr>
                            <th scope="col" class="p-3 text-left font-semibold">Permission</th>
                            <th
                                v-for="role in roles"
                                :key="role.key"
                                scope="col"
                                class="p-2 text-center text-xs font-semibold"
                                :class="role.key === currentRole && 'bg-brand-soft text-brand'"
                            >
                                {{ role.name }}
                                <span class="block font-normal text-muted-foreground">{{
                                    role.scope === 'organization' ? 'Organisation' : 'Établissements'
                                }}</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-for="[group, items] in groups" :key="group">
                            <tr class="bg-background">
                                <th
                                    :colspan="roles.length + 1"
                                    scope="rowgroup"
                                    class="px-3 py-2 text-left text-xs font-semibold text-muted-foreground uppercase"
                                >
                                    {{ group }}
                                </th>
                            </tr>
                            <tr v-for="permission in items" :key="permission.key" class="border-t border-border">
                                <th scope="row" class="p-3 text-left font-normal">
                                    {{ permission.label }}
                                    <code class="ml-1 text-xs text-muted-foreground">{{ permission.key }}</code>
                                    <Badge v-if="!permission.available" variant="outline" class="ml-2 text-[0.65rem]"
                                        >Module à venir</Badge
                                    >
                                </th>
                                <td v-for="role in roles" :key="role.key" class="p-2 text-center">
                                    <Check
                                        v-if="role.permissions.includes(permission.key)"
                                        class="mx-auto size-4 text-success"
                                        :aria-label="`${role.name} : autorisé`"
                                    />
                                    <Minus
                                        v-else
                                        class="mx-auto size-4 text-muted-foreground/50"
                                        :aria-label="`${role.name} : non autorisé`"
                                    />
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </Card>
            <p class="text-sm text-muted-foreground">
                Le super administrateur relève de la plateforme RestoGest et n'a pas accès aux données des organisations
                par défaut.
            </p>
        </div>
    </AppLayout>
</template>
