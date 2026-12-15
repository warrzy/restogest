<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';

import type { Breadcrumb } from '@/types/global';

defineProps<{ items: Breadcrumb[] }>();
</script>

<template>
    <nav v-if="items.length > 1" aria-label="Fil d'Ariane" class="hidden text-sm md:block" data-testid="breadcrumbs">
        <ol class="flex items-center gap-1 text-muted-foreground">
            <li v-for="(item, index) in items" :key="index" class="flex items-center gap-1">
                <ChevronRight v-if="index > 0" class="size-4" aria-hidden="true" />
                <Link v-if="item.href && index < items.length - 1" :href="item.href" class="hover:text-foreground">
                    {{ item.label }}
                </Link>
                <span v-else :aria-current="index === items.length - 1 ? 'page' : undefined" class="text-foreground">
                    {{ item.label }}
                </span>
            </li>
        </ol>
    </nav>
</template>
