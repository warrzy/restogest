<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Check, ChevronDown, Store } from '@lucide/vue';
import {
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuPortal,
    DropdownMenuRoot,
    DropdownMenuTrigger,
} from 'reka-ui';
import { computed } from 'vue';

const page = usePage();
const tenant = computed(() => page.props.tenant);

function switchTo(ulid: string): void {
    if (ulid !== tenant.value?.establishment?.ulid) {
        router.post('/app/contexte/etablissement', { establishment: ulid }, { preserveScroll: true });
    }
}
</script>

<template>
    <DropdownMenuRoot v-if="tenant">
        <DropdownMenuTrigger
            class="flex h-10 max-w-[9.5rem] items-center gap-2 rounded-md border border-border bg-card px-3 text-sm font-medium hover:bg-muted disabled:opacity-60 sm:max-w-xs"
            data-testid="establishment-switcher"
            :disabled="tenant.establishments.length === 0"
        >
            <Store class="size-4 shrink-0 text-brand" aria-hidden="true" />
            <span class="truncate">{{ tenant.establishment?.name ?? 'Aucun établissement' }}</span>
            <ChevronDown class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent
                align="end"
                :side-offset="6"
                class="z-50 w-64 rounded-lg border border-border bg-popover p-1 shadow-md"
            >
                <DropdownMenuLabel class="px-2 py-1.5 text-xs font-semibold text-muted-foreground"
                    >Établissement actif</DropdownMenuLabel
                >
                <DropdownMenuItem
                    v-for="est in tenant.establishments"
                    :key="est.ulid"
                    class="flex min-h-10 cursor-pointer items-center gap-2 rounded-md px-2 text-sm outline-none data-highlighted:bg-muted"
                    :data-testid="`switch-establishment-${est.ulid}`"
                    @select="switchTo(est.ulid)"
                >
                    <span class="flex-1 truncate">{{ est.name }}</span>
                    <Check
                        v-if="est.ulid === tenant.establishment?.ulid"
                        class="size-4 text-brand"
                        aria-hidden="true"
                    />
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
