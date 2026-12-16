<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Building2, MailPlus, Store, Users } from '@lucide/vue';
import { computed } from 'vue';

import EmptyState from '@/components/app/EmptyState.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';

const props = defineProps<{
    counts: {
        establishments: number;
        activeEstablishments: number;
        members: number | null;
        pendingInvitations: number | null;
    };
    establishment: { ulid: string; name: string; type: string; city: string; services: string[] } | null;
    plan: {
        name: string | null;
        status: string | null;
        status_label: string | null;
        trial_ends_at: string | null;
        period_end: string | null;
        quotas: { key: string; label: string; limit: number | null; usage: number; over: boolean }[];
    };
}>();

const page = usePage();
const tenant = computed(() => page.props.tenant);
const can = (permission: string) => tenant.value?.permissions.includes(permission) ?? false;
const formatDate = (iso: string) => new Date(iso).toLocaleDateString('fr-FR');
</script>

<template>
    <AppLayout title="Tableau de bord">
        <div class="flex flex-col gap-6">
            <section aria-labelledby="welcome-title">
                <h2
                    id="welcome-title"
                    class="text-xl font-semibold tracking-tight"
                    data-testid="dashboard-organization"
                >
                    {{ tenant?.organization.name }}
                </h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Connecté en tant que {{ tenant?.role.name }}. Les indicateurs d'activité apparaîtront avec les
                    modules de vente.
                </p>
            </section>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Card data-testid="count-establishments">
                    <CardHeader class="flex-row items-center gap-3">
                        <Building2 class="size-5 text-brand" aria-hidden="true" />
                        <CardTitle class="text-sm font-medium">Établissements accessibles</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p class="font-display text-4xl font-extrabold text-brand-night tabular-nums">
                            {{ props.counts.establishments }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            dont {{ props.counts.activeEstablishments }} actif(s)
                        </p>
                    </CardContent>
                </Card>
                <Card v-if="props.counts.members !== null" data-testid="count-members">
                    <CardHeader class="flex-row items-center gap-3">
                        <Users class="size-5 text-brand" aria-hidden="true" />
                        <CardTitle class="text-sm font-medium">Collaborateurs actifs</CardTitle>
                    </CardHeader>
                    <CardContent
                        ><p class="font-display text-4xl font-extrabold text-brand-night tabular-nums">
                            {{ props.counts.members }}
                        </p></CardContent
                    >
                </Card>
                <Card v-if="props.counts.pendingInvitations !== null" data-testid="count-invitations">
                    <CardHeader class="flex-row items-center gap-3">
                        <MailPlus class="size-5 text-brand" aria-hidden="true" />
                        <CardTitle class="text-sm font-medium">Invitations en attente</CardTitle>
                    </CardHeader>
                    <CardContent
                        ><p class="font-display text-4xl font-extrabold text-brand-night tabular-nums">
                            {{ props.counts.pendingInvitations }}
                        </p></CardContent
                    >
                </Card>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <Card class="lg:col-span-2" data-testid="current-establishment">
                    <CardHeader>
                        <CardTitle>Établissement actif</CardTitle>
                        <CardDescription>Choisissez-le dans la barre supérieure.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div v-if="props.establishment" class="flex flex-wrap items-center gap-3">
                            <Store class="size-6 text-brand" aria-hidden="true" />
                            <div class="flex-1">
                                <p class="font-semibold" data-testid="current-establishment-name">
                                    {{ props.establishment.name }}
                                </p>
                                <p class="text-sm text-muted-foreground">
                                    {{ props.establishment.type }} · {{ props.establishment.city }}
                                </p>
                            </div>
                            <Badge v-for="service in props.establishment.services" :key="service" variant="outline">{{
                                service
                            }}</Badge>
                        </div>
                        <EmptyState
                            v-else
                            :icon="Building2"
                            title="Aucun établissement accessible"
                            description="Aucun établissement actif ne vous est attribué. Contactez votre administrateur."
                        >
                            <Button v-if="can('establishment.create')" as-child
                                ><Link href="/app/etablissements/nouveau">Créer un établissement</Link></Button
                            >
                        </EmptyState>
                    </CardContent>
                </Card>

                <Card data-testid="plan-status">
                    <CardHeader>
                        <CardTitle>Votre offre</CardTitle>
                        <CardDescription v-if="props.plan.name">
                            {{ props.plan.name }} · {{ props.plan.status_label }}
                            <template v-if="props.plan.status === 'trialing' && props.plan.trial_ends_at">
                                jusqu'au {{ formatDate(props.plan.trial_ends_at) }}</template
                            >
                        </CardDescription>
                        <CardDescription v-else>Aucun abonnement enregistré pour le moment.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <ul class="flex flex-col gap-3">
                            <li
                                v-for="quota in props.plan.quotas.filter(
                                    (q) => q.key === 'establishments' || q.key === 'users',
                                )"
                                :key="quota.key"
                                :data-testid="`quota-${quota.key}`"
                            >
                                <div class="flex items-baseline justify-between text-sm">
                                    <span class="font-medium first-letter:uppercase">{{ quota.label }}</span>
                                    <span
                                        class="tabular-nums"
                                        :class="quota.over ? 'font-semibold text-destructive' : ''"
                                    >
                                        {{ quota.usage }} / {{ quota.limit ?? 'illimité' }}
                                    </span>
                                </div>
                                <div
                                    v-if="quota.limit !== null"
                                    class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-muted"
                                >
                                    <div
                                        class="h-full rounded-full"
                                        :class="quota.over ? 'bg-destructive' : 'bg-brand'"
                                        :style="{
                                            width: `${Math.min(100, quota.limit === 0 ? 100 : (quota.usage / quota.limit) * 100)}%`,
                                        }"
                                    />
                                </div>
                                <p v-if="quota.over" class="mt-1 text-xs text-destructive">
                                    Au-delà de votre offre : rien n'est supprimé, mais les nouvelles créations sont
                                    bloquées.
                                </p>
                            </li>
                        </ul>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
