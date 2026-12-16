<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Building2, Search, User } from '@lucide/vue';
import { DialogContent, DialogOverlay, DialogPortal, DialogRoot, DialogTitle, DialogTrigger } from 'reka-ui';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

interface Hit {
    ulid: string;
    title: string;
    subtitle: string;
    suspended: boolean;
    href: string;
}

/** Recherche administrative globale (Ctrl/⌘ + K). */
const open = ref(false);
const query = ref('');
const results = ref<{ organizations: Hit[]; users: Hit[] }>({ organizations: [], users: [] });
const loading = ref(false);
const highlighted = ref(0);
let timer: ReturnType<typeof setTimeout> | undefined;
let controller: AbortController | undefined;

const flat = computed(() => [
    ...results.value.organizations.map((h) => ({ ...h, kind: 'organization' as const })),
    ...results.value.users.map((h) => ({ ...h, kind: 'user' as const })),
]);

watch(query, (q) => {
    clearTimeout(timer);
    highlighted.value = 0;
    if (q.trim().length < 2) {
        results.value = { organizations: [], users: [] };
        return;
    }
    timer = setTimeout(async () => {
        controller?.abort();
        controller = new AbortController();
        loading.value = true;
        try {
            const response = await fetch(`/super-admin/recherche?q=${encodeURIComponent(q.trim())}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (response.ok) {
                results.value = await response.json();
            }
        } catch {
            /* requête annulée */
        } finally {
            loading.value = false;
        }
    }, 180);
});

function go(href: string) {
    open.value = false;
    query.value = '';
    router.visit(href);
}
function onKeydown(event: KeyboardEvent) {
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        highlighted.value = Math.min(flat.value.length - 1, highlighted.value + 1);
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        highlighted.value = Math.max(0, highlighted.value - 1);
    } else if (event.key === 'Enter') {
        const hit = flat.value[highlighted.value];
        if (hit) {
            go(hit.href);
        }
    }
}
function shortcut(event: KeyboardEvent) {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        open.value = true;
    }
}
onMounted(() => window.addEventListener('keydown', shortcut));
onBeforeUnmount(() => window.removeEventListener('keydown', shortcut));
</script>

<template>
    <DialogRoot v-model:open="open">
        <DialogTrigger as-child>
            <button
                type="button"
                class="flex h-10 w-full max-w-md min-w-0 items-center gap-2 rounded-lg border border-border bg-background px-3 text-sm text-muted-foreground hover:border-admin/40"
                data-testid="admin-search-trigger"
            >
                <Search class="size-4" aria-hidden="true" />
                <span class="min-w-0 flex-1 truncate text-left"
                    >Rechercher<span class="hidden sm:inline"> une entreprise, un utilisateur…</span></span
                >
                <kbd class="hidden rounded border border-border px-1.5 text-[11px] sm:inline">Ctrl K</kbd>
            </button>
        </DialogTrigger>
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-admin/60" />
            <DialogContent
                class="fixed top-[12vh] left-1/2 z-50 w-[calc(100vw-2rem)] max-w-xl -translate-x-1/2 overflow-hidden rounded-xl border border-border bg-card shadow-2xl"
                @keydown="onKeydown"
            >
                <DialogTitle class="sr-only">Recherche administrative</DialogTitle>
                <div class="flex items-center gap-3 border-b border-border px-4">
                    <Search class="size-5 text-muted-foreground" aria-hidden="true" />
                    <input
                        v-model="query"
                        type="search"
                        autofocus
                        aria-label="Rechercher"
                        placeholder="Nom, ville, e-mail, téléphone…"
                        class="h-14 flex-1 bg-transparent text-base outline-none"
                        data-testid="admin-search-input"
                    />
                </div>
                <div class="max-h-[60vh] overflow-y-auto p-2" role="listbox" aria-label="Résultats">
                    <p v-if="query.trim().length < 2" class="px-3 py-6 text-center text-sm text-muted-foreground">
                        Saisissez au moins deux caractères.
                    </p>
                    <p
                        v-else-if="!loading && flat.length === 0"
                        class="px-3 py-6 text-center text-sm text-muted-foreground"
                    >
                        Aucun résultat pour « {{ query }} ».
                    </p>
                    <button
                        v-for="(hit, i) in flat"
                        :key="hit.kind + hit.ulid"
                        type="button"
                        role="option"
                        :aria-selected="i === highlighted"
                        class="flex w-full items-center gap-3 rounded-md px-3 py-2.5 text-left"
                        :class="i === highlighted ? 'bg-muted' : ''"
                        data-testid="admin-search-result"
                        @mouseenter="highlighted = i"
                        @click="go(hit.href)"
                    >
                        <component
                            :is="hit.kind === 'organization' ? Building2 : User"
                            class="size-4 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium">{{ hit.title }}</span>
                            <span class="block truncate text-xs text-muted-foreground">{{ hit.subtitle }}</span>
                        </span>
                        <span v-if="hit.suspended" class="text-xs font-semibold text-status-danger">Suspendu</span>
                        <span class="text-xs text-muted-foreground">{{
                            hit.kind === 'organization' ? 'Entreprise' : 'Utilisateur'
                        }}</span>
                    </button>
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
