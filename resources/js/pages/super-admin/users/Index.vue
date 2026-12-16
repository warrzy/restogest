<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Search, ShieldCheck } from '@lucide/vue';
import { reactive, watch } from 'vue';

import Pagination from '@/components/admin/Pagination.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { ACCOUNT_LABELS } from '@/components/admin/statuses';
import SuperAdminLayout from '@/layouts/SuperAdminLayout.vue';
import { formatDate, relativeTime } from '@/lib/format';
import type { Paginated } from '@/types/global';

interface Row {
    ulid: string;
    name: string;
    email: string;
    initials: string;
    status: string;
    is_platform_admin: boolean;
    organizations_count: number;
    last_login_at: string | null;
    created_at: string | null;
}

const props = defineProps<{ users: Paginated<Row>; filters: Record<string, string | undefined> }>();
const f = reactive({ q: props.filters.q ?? '', status: props.filters.status ?? '', role: props.filters.role ?? '' });
let timer: ReturnType<typeof setTimeout> | undefined;
watch(f, () => {
    clearTimeout(timer);
    timer = setTimeout(
        () =>
            router.get('/super-admin/utilisateurs', Object.fromEntries(Object.entries(f).filter(([, v]) => v)), {
                preserveState: true,
                replace: true,
            }),
        250,
    );
});
</script>

<template>
    <SuperAdminLayout
        title="Utilisateurs"
        :subtitle="`${users.total} compte(s). Aucun mot de passe n'est jamais affiché.`"
    >
        <div class="mb-3 flex flex-wrap gap-2" role="search">
            <label class="relative min-w-56 flex-1">
                <span class="sr-only">Rechercher</span>
                <Search
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <input
                    v-model="f.q"
                    type="search"
                    placeholder="Nom, e-mail, téléphone…"
                    class="h-10 w-full rounded-lg border border-input bg-card pr-3 pl-9 text-sm"
                    data-testid="users-search"
                />
            </label>
            <select
                v-model="f.status"
                class="h-10 rounded-lg border border-input bg-card px-2.5 text-sm"
                aria-label="Statut"
            >
                <option value="">Tous les statuts</option>
                <option value="active">Actifs</option>
                <option value="suspended">Suspendus</option>
                <option value="unverified">Non vérifiés</option>
            </select>
            <select
                v-model="f.role"
                class="h-10 rounded-lg border border-input bg-card px-2.5 text-sm"
                aria-label="Rôle"
            >
                <option value="">Tous les comptes</option>
                <option value="platform">Administrateurs de plateforme</option>
            </select>
        </div>
        <div class="overflow-hidden rounded-xl border border-border bg-card">
            <ul class="divide-y divide-border" data-testid="users-list">
                <li v-for="u in users.data" :key="u.ulid">
                    <Link
                        :href="`/super-admin/utilisateurs/${u.ulid}`"
                        class="flex flex-wrap items-center gap-3 px-4 py-2.5 hover:bg-muted/40"
                    >
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-admin text-xs font-bold text-white"
                            >{{ u.initials }}</span
                        >
                        <span class="min-w-48 flex-1">
                            <span class="flex items-center gap-1.5 font-semibold text-admin"
                                >{{ u.name
                                }}<ShieldCheck
                                    v-if="u.is_platform_admin"
                                    class="size-4 text-brand-gold"
                                    aria-label="Administrateur de plateforme"
                            /></span>
                            <span class="block text-xs text-muted-foreground">{{ u.email }}</span>
                        </span>
                        <span class="hidden w-28 text-xs text-muted-foreground sm:block"
                            >{{ u.organizations_count }} organisation(s)</span
                        >
                        <span class="hidden w-32 text-xs text-muted-foreground md:block">{{
                            u.last_login_at ? relativeTime(u.last_login_at) : 'Jamais connecté'
                        }}</span>
                        <span class="hidden w-28 text-xs text-muted-foreground lg:block"
                            >Créé le {{ formatDate(u.created_at) }}</span
                        >
                        <StatusBadge :status="u.status" :label="ACCOUNT_LABELS[u.status] ?? u.status" />
                    </Link>
                </li>
            </ul>
            <p v-if="!users.data.length" class="px-4 py-10 text-center text-sm text-muted-foreground">
                Aucun utilisateur ne correspond.
            </p>
        </div>
        <div class="mt-3">
            <Pagination :links="users.links" :from="users.from" :to="users.to" :total="users.total" />
        </div>
    </SuperAdminLayout>
</template>
