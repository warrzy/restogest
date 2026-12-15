<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { MailPlus, Pencil, RotateCw, Search, UserCheck, UserX, Users, XCircle } from '@lucide/vue';
import { reactive, watch } from 'vue';

import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import UserAvatar from '@/components/app/UserAvatar.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';

interface Member {
    ulid: string;
    name: string;
    email: string;
    avatar_url: string | null;
    initials: string;
    role: { key: string; name: string };
    establishments: string[] | null;
    is_active: boolean;
    is_self: boolean;
    can_manage: boolean;
}
interface PendingInvite {
    ulid: string;
    email: string;
    role: string;
    establishments: string[] | null;
    status: string;
    expires_at: string;
    send_count: number;
}

const props = defineProps<{
    members: Member[];
    invitations: PendingInvite[];
    filters: { q: string; status: string };
    can: { invite: boolean };
}>();

const filters = reactive({ ...props.filters });
let timer: ReturnType<typeof setTimeout> | undefined;
watch(filters, () => {
    clearTimeout(timer);
    timer = setTimeout(
        () =>
            router.get(
                '/app/collaborateurs',
                { ...filters },
                { preserveState: true, replace: true, preserveScroll: true },
            ),
        300,
    );
});

const formatDate = (iso: string) => new Date(iso).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long' });
const post = (url: string) => router.post(url, {}, { preserveScroll: true });
</script>

<template>
    <AppLayout title="Collaborateurs" :breadcrumbs="[{ label: 'Collaborateurs' }]">
        <div class="flex flex-col gap-6">
            <PageHeader
                title="Équipe"
                description="Collaborateurs de l'organisation, leurs rôles et leurs établissements."
            >
                <template #actions>
                    <Button v-if="can.invite" as-child data-testid="invite-open"
                        ><Link href="/app/collaborateurs/inviter"><MailPlus aria-hidden="true" /> Inviter</Link></Button
                    >
                </template>
            </PageHeader>

            <Card v-if="can.invite && invitations.length" data-testid="pending-invitations">
                <CardHeader><CardTitle>Invitations</CardTitle></CardHeader>
                <CardContent>
                    <ul class="divide-y divide-border">
                        <li
                            v-for="invite in invitations"
                            :key="invite.ulid"
                            class="flex flex-wrap items-center gap-3 py-3"
                            :data-testid="`invitation-${invite.email}`"
                        >
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">{{ invite.email }}</p>
                                <p class="text-xs text-muted-foreground">
                                    {{ invite.role }} ·
                                    {{ invite.establishments?.join(', ') ?? 'tous les établissements' }}
                                </p>
                            </div>
                            <Badge v-if="invite.status === 'expired'" variant="outline" class="text-destructive"
                                >Expirée</Badge
                            >
                            <Badge v-else variant="outline">Expire le {{ formatDate(invite.expires_at) }}</Badge>
                            <Button
                                variant="outline"
                                size="sm"
                                :data-testid="`invitation-resend-${invite.email}`"
                                @click="post(`/app/collaborateurs/invitations/${invite.ulid}/renvoyer`)"
                                ><RotateCw /> Renvoyer</Button
                            >
                            <ConfirmDialog
                                title="Annuler l'invitation ?"
                                :description="`Le lien envoyé à ${invite.email} ne fonctionnera plus.`"
                                confirm-label="Annuler l'invitation"
                                destructive
                                @confirm="post(`/app/collaborateurs/invitations/${invite.ulid}/annuler`)"
                            >
                                <Button variant="ghost" size="sm" :data-testid="`invitation-revoke-${invite.email}`"
                                    ><XCircle /> Annuler</Button
                                >
                            </ConfirmDialog>
                        </li>
                    </ul>
                </CardContent>
            </Card>

            <div class="grid gap-3 sm:grid-cols-[1fr_auto]" role="search">
                <label class="relative">
                    <span class="sr-only">Rechercher</span>
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <input
                        v-model="filters.q"
                        type="search"
                        placeholder="Rechercher par nom ou e-mail"
                        data-testid="member-search"
                        class="h-11 w-full rounded-md border border-input bg-card pr-3 pl-9 text-base outline-none focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring/30 sm:text-sm"
                    />
                </label>
                <select
                    v-model="filters.status"
                    aria-label="Statut"
                    class="h-11 rounded-md border border-input bg-card px-3 text-sm"
                >
                    <option value="">Tous</option>
                    <option value="active">Actifs</option>
                    <option value="inactive">Désactivés</option>
                </select>
            </div>

            <EmptyState v-if="!members.length" :icon="Users" title="Aucun collaborateur trouvé" />
            <ul v-else class="grid gap-3 md:grid-cols-2" data-testid="member-list">
                <li v-for="member in members" :key="member.ulid">
                    <Card
                        class="h-full gap-0 p-4"
                        :data-testid="`member-${member.email}`"
                        :data-active="member.is_active"
                    >
                        <div class="flex items-start gap-3">
                            <UserAvatar :name="member.name" :initials="member.initials" :url="member.avatar_url" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">
                                    {{ member.name }}
                                    <span v-if="member.is_self" class="text-xs text-muted-foreground">(vous)</span>
                                </p>
                                <p class="truncate text-sm text-muted-foreground">{{ member.email }}</p>
                                <div class="mt-2 flex flex-wrap gap-1">
                                    <Badge variant="outline" :data-testid="`member-role-${member.email}`">{{
                                        member.role.name
                                    }}</Badge>
                                    <Badge v-if="!member.is_active" variant="destructive">Désactivé</Badge>
                                </div>
                                <p class="mt-2 text-xs text-muted-foreground">
                                    {{
                                        member.establishments
                                            ? member.establishments.join(', ') || 'Aucun établissement'
                                            : 'Tous les établissements'
                                    }}
                                </p>
                            </div>
                        </div>
                        <div
                            v-if="member.can_manage"
                            class="mt-3 flex flex-wrap justify-end gap-2 border-t border-border pt-3"
                        >
                            <Button as-child variant="outline" size="sm"
                                ><Link
                                    :href="`/app/collaborateurs/${member.ulid}/modifier`"
                                    :data-testid="`member-edit-${member.email}`"
                                    ><Pencil /> Modifier</Link
                                ></Button
                            >
                            <ConfirmDialog
                                v-if="member.is_active"
                                title="Désactiver ce collaborateur ?"
                                :description="`${member.name} perdra immédiatement l'accès à l'organisation.`"
                                confirm-label="Désactiver"
                                destructive
                                @confirm="post(`/app/collaborateurs/${member.ulid}/desactiver`)"
                            >
                                <Button variant="outline" size="sm" :data-testid="`member-deactivate-${member.email}`"
                                    ><UserX /> Désactiver</Button
                                >
                            </ConfirmDialog>
                            <Button
                                v-else
                                variant="outline"
                                size="sm"
                                @click="post(`/app/collaborateurs/${member.ulid}/reactiver`)"
                                ><UserCheck /> Réactiver</Button
                            >
                        </div>
                    </Card>
                </li>
            </ul>
        </div>
    </AppLayout>
</template>
