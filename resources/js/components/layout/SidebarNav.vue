<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

import { Badge } from '@/components/ui/badge';
import type { NavSection } from '@/config/navigation';
import { isNavItemActive } from '@/config/navigation';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        sections: NavSection[];
        currentUrl: string;
        collapsed?: boolean;
    }>(),
    { collapsed: false },
);

const emit = defineEmits<{ navigate: [] }>();

const itemClass = 'flex min-h-touch w-full items-center gap-3 rounded-md px-3 text-sm font-medium transition-colors';
</script>

<template>
    <nav aria-label="Navigation principale" class="flex flex-col gap-5">
        <div v-for="section in props.sections" :key="section.key" class="flex flex-col gap-1">
            <p
                v-if="!props.collapsed"
                class="px-3 pb-1 text-xs font-semibold tracking-wide text-sidebar-muted uppercase"
            >
                {{ section.label }}
            </p>
            <ul class="flex flex-col gap-0.5">
                <li v-for="item in section.items" :key="item.key">
                    <Link
                        v-if="item.status === 'available'"
                        :href="item.href"
                        :data-testid="`nav-${item.key}`"
                        :title="props.collapsed ? item.label : undefined"
                        :aria-current="isNavItemActive(item, props.currentUrl) ? 'page' : undefined"
                        :class="
                            cn(
                                itemClass,
                                props.collapsed && 'justify-center px-0',
                                isNavItemActive(item, props.currentUrl)
                                    ? 'bg-sidebar-active text-sidebar-active-foreground'
                                    : 'text-sidebar-foreground hover:bg-muted',
                            )
                        "
                        @click="emit('navigate')"
                    >
                        <component :is="item.icon" class="size-5 shrink-0" aria-hidden="true" />
                        <span :class="props.collapsed ? 'sr-only' : 'truncate'">{{ item.label }}</span>
                    </Link>
                    <span
                        v-else
                        :data-testid="`nav-${item.key}`"
                        aria-disabled="true"
                        :title="props.collapsed ? `${item.label} (bientôt disponible)` : undefined"
                        :class="
                            cn(
                                itemClass,
                                props.collapsed && 'justify-center px-0',
                                'cursor-not-allowed text-sidebar-muted',
                            )
                        "
                    >
                        <component :is="item.icon" class="size-5 shrink-0" aria-hidden="true" />
                        <span :class="props.collapsed ? 'sr-only' : 'truncate'">{{ item.label }}</span>
                        <Badge
                            v-if="!props.collapsed"
                            variant="outline"
                            class="ml-auto text-[0.65rem] text-sidebar-muted"
                        >
                            Bientôt
                        </Badge>
                    </span>
                </li>
            </ul>
        </div>
    </nav>
</template>
