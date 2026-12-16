<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Building, Check, ChevronsUpDown, Plus } from '@lucide/vue';
import {
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuPortal,
    DropdownMenuRoot,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from 'reka-ui';
import { computed } from 'vue';

defineProps<{ collapsed?: boolean }>();

const page = usePage();
const tenant = computed(() => page.props.tenant);

function switchTo(ulid: string): void {
    if (ulid !== tenant.value?.organization.ulid) {
        router.post('/app/contexte/organisation', { organization: ulid });
    }
}
</script>

<template>
    <DropdownMenuRoot v-if="tenant">
        <DropdownMenuTrigger
            class="flex min-h-touch w-full items-center gap-3 rounded-md px-2 text-left hover:bg-sidebar-hover"
            data-testid="organization-switcher"
            :aria-label="`Organisation active : ${tenant.organization.name}`"
        >
            <span
                class="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-md bg-brand text-white"
            >
                <img
                    v-if="tenant.organization.logo_url"
                    :src="tenant.organization.logo_url"
                    alt=""
                    class="size-full object-cover"
                />
                <Building v-else class="size-5" aria-hidden="true" />
            </span>
            <span v-if="!collapsed" class="flex min-w-0 flex-1 flex-col">
                <span class="truncate text-sm font-semibold text-sidebar-foreground">{{
                    tenant.organization.name
                }}</span>
                <span class="truncate text-xs text-sidebar-muted">{{ tenant.role.name }}</span>
            </span>
            <ChevronsUpDown v-if="!collapsed" class="size-4 shrink-0 text-sidebar-muted" aria-hidden="true" />
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent
                align="start"
                :side-offset="6"
                class="z-50 w-64 rounded-lg border border-border bg-popover p-1 shadow-md"
            >
                <DropdownMenuLabel class="px-2 py-1.5 text-xs font-semibold text-muted-foreground"
                    >Mes organisations</DropdownMenuLabel
                >
                <DropdownMenuItem
                    v-for="org in tenant.organizations"
                    :key="org.ulid"
                    class="flex min-h-10 cursor-pointer items-center gap-2 rounded-md px-2 text-sm outline-none data-highlighted:bg-muted"
                    :data-testid="`switch-organization-${org.ulid}`"
                    @select="switchTo(org.ulid)"
                >
                    <span class="flex-1 truncate">{{ org.name }}</span>
                    <Check v-if="org.ulid === tenant.organization.ulid" class="size-4 text-brand" aria-hidden="true" />
                </DropdownMenuItem>
                <DropdownMenuSeparator class="my-1 h-px bg-border" />
                <DropdownMenuItem
                    class="flex min-h-10 cursor-pointer items-center gap-2 rounded-md px-2 text-sm outline-none data-highlighted:bg-muted"
                    @select="router.visit('/onboarding?nouvelle=1')"
                >
                    <Plus class="size-4" aria-hidden="true" /> Créer une organisation
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
