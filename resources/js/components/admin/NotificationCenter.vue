<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Bell, CircleAlert, Info, TriangleAlert } from '@lucide/vue';
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui';

import type { PlatformNotification } from '@/types/global';

defineProps<{ items: PlatformNotification[] }>();

const icon = { info: Info, warning: TriangleAlert, danger: CircleAlert } as const;
const tone = { info: 'text-status-info', warning: 'text-status-warning', danger: 'text-status-danger' } as const;
</script>

<template>
    <PopoverRoot>
        <PopoverTrigger
            class="relative flex size-10 items-center justify-center rounded-lg hover:bg-muted"
            :aria-label="`Notifications (${items.length})`"
            data-testid="admin-notifications"
        >
            <Bell class="size-5" aria-hidden="true" />
            <span
                v-if="items.length"
                class="absolute top-1.5 right-1.5 flex size-4 items-center justify-center rounded-full bg-brand-accent text-[10px] font-bold text-white"
                >{{ items.length }}</span
            >
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent
                align="end"
                :side-offset="8"
                class="z-50 w-80 rounded-xl border border-border bg-card p-2 shadow-xl"
            >
                <p class="px-2 pt-1 pb-2 text-sm font-semibold">À traiter</p>
                <p v-if="!items.length" class="px-2 pb-3 text-sm text-muted-foreground">
                    Rien à signaler pour le moment.
                </p>
                <component
                    :is="item.href ? Link : 'div'"
                    v-for="item in items"
                    :key="item.kind"
                    :href="item.href ?? undefined"
                    class="flex items-start gap-3 rounded-md px-2 py-2 text-sm hover:bg-muted"
                >
                    <component
                        :is="icon[item.level]"
                        class="mt-0.5 size-4 shrink-0"
                        :class="tone[item.level]"
                        aria-hidden="true"
                    />
                    <span>{{ item.title }}</span>
                </component>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
