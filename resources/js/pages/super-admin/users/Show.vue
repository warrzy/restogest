<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { ChevronLeft, KeyRound, LogOut, ShieldCheck } from '@lucide/vue';
import { computed } from 'vue';

import ReasonDialog from '@/components/admin/ReasonDialog.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { ACCOUNT_LABELS } from '@/components/admin/statuses';
import { Button } from '@/components/ui/button';
import SuperAdminLayout from '@/layouts/SuperAdminLayout.vue';
import { formatDate } from '@/lib/format';

const props = defineProps<{
    user: {
        ulid: string;
        name: string;
        email: string;
        phone: string | null;
        initials: string;
        status: string;
        is_platform_admin: boolean;
        organizations_count: number;
        last_login_at: string | null;
        created_at: string | null;
        deactivation_reason: string | null;
        two_factor: boolean;
        sessions_revoked_at: string | null;
    };
    memberships: {
        organization: string;
        organization_ulid: string;
        organization_suspended: boolean;
        role: string;
        active: boolean;
        since: string;
    }[];
    history: { id: number; label: string; user: string | null; at: string; ip: string | null }[];
}>();

const page = usePage();
const base = computed(() => `/super-admin/utilisateurs/${props.user.ulid}`);
const isSelf = computed(() => page.props.auth?.user.ulid === props.user.ulid);
const post = (suffix: string) => router.post(`${base.value}/${suffix}`, {}, { preserveScroll: true });
</script>

<template>
    <SuperAdminLayout :title="user.name" :subtitle="user.email">
        <template #breadcrumb>
            <Link
                href="/super-admin/utilisateurs"
                class="mb-1 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                ><ChevronLeft class="size-4" />Utilisateurs</Link
            >
        </template>
        <template #actions>
            <StatusBadge :status="user.status" :label="ACCOUNT_LABELS[user.status] ?? user.status" />
            <StatusBadge v-if="user.is_platform_admin" tone="info" label="Administrateur de plateforme" />
        </template>

        <div class="grid gap-4 lg:grid-cols-3">
            <section class="rounded-xl border border-border bg-card p-4 lg:col-span-2">
                <h2 class="mb-3 font-display text-lg font-bold text-admin">Compte</h2>
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-muted-foreground">Téléphone</dt>
                        <dd class="font-medium">{{ user.phone ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Créé le</dt>
                        <dd class="font-medium">{{ formatDate(user.created_at) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Dernière connexion</dt>
                        <dd class="font-medium">{{ formatDate(user.last_login_at, true) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted-foreground">Double authentification</dt>
                        <dd class="font-medium">{{ user.two_factor ? 'Activée' : 'Non activée' }}</dd>
                    </div>
                    <div v-if="user.sessions_revoked_at">
                        <dt class="text-xs text-muted-foreground">Sessions révoquées le</dt>
                        <dd class="font-medium">{{ formatDate(user.sessions_revoked_at, true) }}</dd>
                    </div>
                    <div v-if="user.deactivation_reason" class="sm:col-span-2">
                        <dt class="text-xs text-muted-foreground">Motif de suspension</dt>
                        <dd class="font-medium text-status-danger">{{ user.deactivation_reason }}</dd>
                    </div>
                </dl>
                <h3 class="mt-5 mb-2 font-semibold">Organisations et rôles</h3>
                <ul
                    class="divide-y divide-border rounded-lg border border-border text-sm"
                    data-testid="user-memberships"
                >
                    <li
                        v-for="m in memberships"
                        :key="m.organization_ulid"
                        class="flex flex-wrap items-center justify-between gap-2 px-3 py-2"
                    >
                        <Link
                            :href="`/super-admin/entreprises/${m.organization_ulid}`"
                            class="font-medium text-admin hover:underline"
                            >{{ m.organization }}</Link
                        >
                        <span class="flex items-center gap-2"
                            ><span>{{ m.role }}</span
                            ><StatusBadge
                                :tone="m.active ? 'success' : 'neutral'"
                                :label="m.active ? 'Actif' : 'Désactivé'"
                        /></span>
                    </li>
                    <li v-if="!memberships.length" class="px-3 py-4 text-center text-muted-foreground">
                        Aucune organisation.
                    </li>
                </ul>
            </section>

            <section class="flex flex-col gap-2 rounded-xl border border-border bg-card p-4" data-testid="user-actions">
                <h2 class="mb-1 font-display text-lg font-bold text-admin">Actions</h2>
                <Button variant="outline" class="justify-start" @click="post('sessions')"
                    ><LogOut />Révoquer les sessions</Button
                >
                <Button variant="outline" class="justify-start" @click="post('reinitialisation')"
                    ><KeyRound />Envoyer un lien de réinitialisation</Button
                >
                <Button v-if="!isSelf" variant="outline" class="justify-start" @click="post('administrateur')"
                    ><ShieldCheck />{{
                        user.is_platform_admin
                            ? 'Retirer le rôle administrateur'
                            : 'Nommer administrateur de plateforme'
                    }}</Button
                >
                <ReasonDialog
                    v-if="user.status !== 'suspended' && !isSelf"
                    title="Suspendre le compte"
                    description="La personne est déconnectée immédiatement et ne peut plus se connecter. Ses données et appartenances sont conservées."
                    :action="`${base}/suspendre`"
                    confirm-label="Suspendre le compte"
                    testid="suspend-user"
                >
                    <Button variant="destructive" class="justify-start">Suspendre le compte</Button>
                </ReasonDialog>
                <Button v-if="user.status === 'suspended'" class="justify-start" @click="post('reactiver')"
                    >Réactiver le compte</Button
                >
                <p v-if="$page.props.errors.user" class="text-sm text-destructive">{{ $page.props.errors.user }}</p>
            </section>

            <section class="overflow-hidden rounded-xl border border-border bg-card lg:col-span-3">
                <h2 class="px-4 pt-4 pb-2 font-display text-lg font-bold text-admin">Historique administratif</h2>
                <ol class="divide-y divide-border text-sm">
                    <li
                        v-for="h in history"
                        :key="h.id"
                        class="flex flex-wrap items-baseline justify-between gap-2 px-4 py-2"
                    >
                        <span
                            ><span class="font-medium">{{ h.label }}</span
                            ><span v-if="h.user" class="text-xs text-muted-foreground"> · par {{ h.user }}</span></span
                        >
                        <span class="text-xs text-muted-foreground"
                            >{{ formatDate(h.at, true) }}<template v-if="h.ip"> · {{ h.ip }}</template></span
                        >
                    </li>
                    <li v-if="!history.length" class="px-4 py-6 text-center text-muted-foreground">Aucun événement.</li>
                </ol>
            </section>
        </div>
    </SuperAdminLayout>
</template>
