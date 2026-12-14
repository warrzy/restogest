<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

import { Badge } from '@/components/ui/badge';
import type { NavSection } from '@/config/navigation';
import { isNavItemActive } from '@/config/navigation';
import { cn } from '@/lib/utils';

const props = defineProps<{
    sections: NavSection[];
    currentUrl: string;
}>();

const emit = defineEmits<{ navigate: [] }>();

const itemClass = 'flex min-h-touch w-full items-center gap-3 rounded-md px-3 text-sm font-medium transition-colors';
</script>

<template>
    <nav aria-label="Navigation principale" class="flex flex-col gap-6">
        <div v-for="section in props.sections" :key="section.key" class="flex flex-col gap-1">
            <p class="px-3 pb-1 text-xs font-semibold tracking-wide text-sidebar-muted uppercase">
                {{ section.label }}
            </p>
            <ul class="flex flex-col gap-0.5">
                <li v-for="item in section.items" :key="item.key">
                    <Link
                        v-if="item.status === 'available'"
                        :href="item.href"
                        :data-testid="`nav-${item.key}`"
                        :aria-current="isNavItemActive(item, props.currentUrl) ? 'page' : undefined"
                        :class="
                            cn(
                                itemClass,
                                isNavItemActive(item, props.currentUrl)
                                    ? 'bg-sidebar-active text-sidebar-active-foreground'
                                    : 'text-sidebar-foreground hover:bg-muted',
                            )
                        "
                        @click="emit('navigate')"
                    >
                        <component :is="item.icon" class="size-5 shrink-0" aria-hidden="true" />
                        <span class="truncate">{{ item.label }}</span>
                    </Link>
                    <span
                        v-else
                        :data-testid="`nav-${item.key}`"
                        aria-disabled="true"
                        :class="cn(itemClass, 'cursor-not-allowed text-sidebar-muted')"
                    >
                        <component :is="item.icon" class="size-5 shrink-0" aria-hidden="true" />
                        <span class="truncate">{{ item.label }}</span>
                        <Badge variant="outline" class="ml-auto text-[0.65rem] text-sidebar-muted">Bientôt</Badge>
                    </span>
                </li>
            </ul>
        </div>
    </nav>
</template>
