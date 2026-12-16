<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    links: { url: string | null; label: string; active: boolean }[];
    from: number | null;
    to: number | null;
    total: number;
}>();

const clean = (label: string) =>
    label
        .replace('&laquo;', '‹')
        .replace('&raquo;', '›')
        .replace(/Previous|Précédent/i, '‹')
        .replace(/Next|Suivant/i, '›');
</script>

<template>
    <nav v-if="total > 0" class="flex flex-wrap items-center justify-between gap-3 text-sm" aria-label="Pagination">
        <p class="text-muted-foreground">{{ from }}–{{ to }} sur {{ total }}</p>
        <div v-if="links.length > 3" class="flex flex-wrap gap-1">
            <template v-for="(link, i) in links" :key="i">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    class="flex min-h-9 min-w-9 items-center justify-center rounded-md border px-2 tabular-nums"
                    :class="link.active ? 'border-admin bg-admin text-white' : 'border-border bg-card hover:bg-muted'"
                    :aria-current="link.active ? 'page' : undefined"
                    >{{ clean(link.label) }}</Link
                >
                <span v-else class="flex min-h-9 min-w-9 items-center justify-center px-2 text-muted-foreground">{{
                    clean(link.label)
                }}</span>
            </template>
        </div>
    </nav>
</template>
