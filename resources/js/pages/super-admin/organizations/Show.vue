<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { Check, ChevronLeft, KeyRound, Minus, Receipt, ShieldAlert } from '@lucide/vue';
import { computed, reactive } from 'vue';

import ReasonDialog from '@/components/admin/ReasonDialog.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { INTEGRATION_LABELS } from '@/components/admin/statuses';
import { Button } from '@/components/ui/button';
import SuperAdminLayout from '@/layouts/SuperAdminLayout.vue';
import { formatDate, formatMoney, limitLabel, relativeTime } from '@/lib/format';

interface Subscription {
    ulid: string;
    plan_name: string;
    plan_version: number;
    plan_current_version: number;
    status: string;
    status_label: string;
    cycle: string;
    cycle_label: string;
    price_minor: number | null;
    currency: string;
    limits: Record<string, number | null>;
    features: string[];
    trial_ends_at: string | null;
    current_period_end: string | null;
    past_due_since: string | null;
    canceled_at: string | null;
    created_at: string;
}
interface Integration {
    key: string;
    name: string;
    category: string;
    description: string;
    availability: string;
    blocker: string | null;
    status: string;
    ulid: string | null;
    fields: { key: string; label: string; secret: boolean; value: string | null; is_set: boolean }[];
    logs: { status: string; message: string | null; at: string }[];
    updated_at: string | null;
}

const props = defineProps<{
    tab: string;
    organization: Record<string, string | number | boolean | null> & {
        ulid: string;
        name: string;
        status: string;
        status_label: string;
    };
    quotas: { key: string; label: string; limit: number | null; usage: number; over: boolean }[];
    supportAccess: { ulid: string; expires_at: string; reason: string } | null;
    establishments: {
        ulid: string;
        name: string;
        type: string;
        city: string;
        country: string;
        active: boolean;
        hours: { day: number; opens: string; closes: string }[] | null;
    }[];
    members: {
        user_ulid: string;
        name: string;
        email: string;
        role: string;
        active: boolean;
        last_login_at: string | null;
    }[];
    subscription: Subscription | null;
    subscriptionHistory: Subscription[];
    events: {
        id: number;
        type: string;
        from: string | null;
        to: string | null;
        user: string | null;
        at: string;
        data: Record<string, unknown>;
    }[];
    plans: { ulid: string; name: string; monthly: boolean; yearly: boolean; trial_days: number }[];
    cycles: { value: string; label: string }[];
    features: { value: string; label: string }[];
    integrations: Integration[];
    history: { id: number; label: string; user: string | null; at: string; ip: string | null }[];
}>();

const o = computed(() => props.organization);
const base = computed(() => `/super-admin/entreprises/${o.value.ulid}`);
const tabs = [
    ['general', 'Vue générale'],
    ['etablissements', 'Établissements'],
    ['utilisateurs', 'Utilisateurs'],
    ['abonnement', 'Abonnement'],
    ['facturation', 'Facturation'],
    ['modules', 'Modules'],
    ['integrations', 'Intégrations'],
    ['historique', 'Historique'],
] as const;

const assign = useForm({ plan: props.plans[0]?.ulid ?? '', billing_cycle: 'free', trial_days: '' as string | number });
const change = useForm({ plan: props.plans[0]?.ulid ?? '', billing_cycle: props.subscription?.cycle ?? 'free' });
const support = useForm({ reason: '', ticket_reference: '', minutes: 30 });
const configs = reactive<Record<string, Record<string, string>>>(
    Object.fromEntries(
        props.integrations.map((i) => [i.key, Object.fromEntries(i.fields.map((f) => [f.key, f.value ?? '']))]),
    ),
);

const act = (action: string) =>
    router.post(`/super-admin/abonnements/${props.subscription?.ulid}/${action}`, {}, { preserveScroll: true });
const days = ['', 'Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
const eventLabel: Record<string, string> = {
    assigned: 'Attribution',
    renewed: 'Renouvellement',
    suspended: 'Suspension',
    reactivated: 'Réactivation',
    canceled: 'Résiliation',
    plan_changed: "Changement d'offre",
    trial_ended: "Fin d'essai",
    period_ended: 'Fin de période',
    expired: 'Expiration',
};
const select = 'h-10 w-full rounded-lg border border-input bg-card px-2.5 text-sm';
const info = computed(
    () =>
        [
            ['Raison sociale', o.value.legal_name],
            ['Forme juridique', o.value.legal_form],
            ['RCCM', o.value.rccm],
            ['Identifiant fiscal', o.value.tax_id],
            ['Adresse', `${o.value.address ?? ''}, ${o.value.city} (${o.value.country})`],
            ['Téléphone', o.value.phone],
            ['E-mail', o.value.email],
            ['Devise / fuseau', `${o.value.currency} · ${o.value.timezone}`],
            ['Créée le', formatDate(String(o.value.created_at))],
        ] as [string, string | number | boolean | null][],
);
</script>

<template>
    <SuperAdminLayout
        :title="o.name"
        :subtitle="`${o.city} · ${o.country} · ${o.establishments_count} établissement(s) · ${o.members_count} utilisateur(s)`"
    >
        <template #breadcrumb>
            <Link
                href="/super-admin/entreprises"
                class="mb-1 inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                ><ChevronLeft class="size-4" />Entreprises</Link
            >
        </template>
        <template #actions>
            <StatusBadge :status="o.status" :label="o.status_label" />
            <ReasonDialog
                v-if="o.status === 'active'"
                title="Suspendre l'organisation"
                description="L'équipe ne pourra plus accéder à l'espace de gestion. Aucune donnée n'est supprimée ; les propriétaires sont prévenus par e-mail."
                :action="`${base}/suspendre`"
                confirm-label="Suspendre"
                testid="suspend-organization"
            >
                <Button variant="destructive" data-testid="suspend-organization-trigger">Suspendre</Button>
            </ReasonDialog>
            <Button
                v-else-if="o.status === 'suspended'"
                data-testid="reactivate-organization"
                @click="router.post(`${base}/reactiver`, {}, { preserveScroll: true })"
                >Réactiver</Button
            >
        </template>

        <div
            v-if="o.status === 'suspended'"
            class="mb-4 flex gap-3 rounded-lg border border-status-danger/30 bg-status-danger-soft p-3 text-sm text-status-danger"
        >
            <ShieldAlert class="size-5 shrink-0" aria-hidden="true" />
            <p>Suspendue depuis le {{ formatDate(String(o.suspended_at), true) }}. Motif : {{ o.suspension_reason }}</p>
        </div>

        <nav class="-mx-4 mb-4 overflow-x-auto px-4 sm:mx-0 sm:px-0" aria-label="Sections de la fiche">
            <ul class="flex min-w-max gap-1 border-b border-border">
                <li v-for="[key, label] in tabs" :key="key">
                    <Link
                        :href="`${base}?onglet=${key}`"
                        preserve-scroll
                        class="-mb-px block border-b-2 px-3 py-2 text-sm font-medium"
                        :class="
                            tab === key
                                ? 'border-brand-gold text-admin'
                                : 'border-transparent text-muted-foreground hover:text-foreground'
                        "
                        :aria-current="tab === key ? 'page' : undefined"
                        :data-testid="`tab-${key}`"
                        >{{ label }}</Link
                    >
                </li>
            </ul>
        </nav>

        <!-- Vue générale -->
        <div v-if="tab === 'general'" class="grid gap-4 lg:grid-cols-3">
            <section class="rounded-xl border border-border bg-card p-4 lg:col-span-2">
                <h2 class="mb-3 font-display text-lg font-bold text-admin">Informations administratives</h2>
                <dl class="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                    <div
                        v-for="[label, value] in info"
                        :key="label"
                        class="flex flex-col border-b border-border/60 pb-2"
                    >
                        <dt class="text-xs text-muted-foreground">{{ label }}</dt>
                        <dd class="font-medium">{{ value || '—' }}</dd>
                    </div>
                </dl>
            </section>
            <section class="rounded-xl border border-border bg-card p-4">
                <h2 class="mb-3 font-display text-lg font-bold text-admin">Quotas</h2>
                <ul class="flex flex-col gap-3 text-sm" data-testid="quotas">
                    <li v-for="q in quotas" :key="q.key">
                        <div class="flex justify-between">
                            <span class="first-letter:uppercase">{{ q.label }}</span><span
                                class="tabular-nums"
                                :class="q.over ? 'font-semibold text-status-danger' : ''"
                                >{{ q.usage }} / {{ limitLabel(q.limit) }}</span
                            >
                        </div>
                        <div v-if="q.limit !== null" class="mt-1 h-1.5 rounded-full bg-muted">
                            <div
                                class="h-full rounded-full"
                                :class="q.over ? 'bg-destructive' : 'bg-brand'"
                                :style="{ width: `${Math.min(100, q.limit ? (q.usage / q.limit) * 100 : 100)}%` }"
                            />
                        </div>
                    </li>
                </ul>
                <p v-if="quotas.some((q) => q.over)" class="mt-3 text-xs text-status-danger">
                    Au-delà de son offre : rien n'est supprimé, les nouvelles créations sont bloquées.
                </p>
            </section>

            <section class="rounded-xl border border-border bg-card p-4 lg:col-span-3" data-testid="support-access">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="flex items-center gap-2 font-display text-lg font-bold text-admin">
                            <KeyRound class="size-4.5" />Accès support temporaire
                        </h2>
                        <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                            Par défaut, seules les informations administratives sont visibles. Un accès en lecture au
                            détail (horaires, affectations) exige un motif, est limité dans le temps, journalisé et
                            signalé aux propriétaires.
                        </p>
                    </div>
                    <div v-if="supportAccess" class="flex items-center gap-3">
                        <StatusBadge
                            tone="warning"
                            :label="`Actif jusqu'à ${new Date(supportAccess.expires_at).toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })}`"
                        />
                        <Button
                            variant="outline"
                            @click="router.delete(`${base}/acces-support`, { preserveScroll: true })"
                            >Révoquer</Button
                        >
                    </div>
                </div>
                <form
                    v-if="!supportAccess"
                    class="mt-3 grid gap-3 md:grid-cols-[1fr_12rem_10rem_auto] md:items-end"
                    @submit.prevent="
                        support.post(`${base}/acces-support`, {
                            preserveScroll: true,
                            onSuccess: () => support.reset(),
                        })
                    "
                >
                    <label class="text-sm"
                        ><span class="font-medium">Motif</span
                        ><input
                            v-model="support.reason"
                            required
                            minlength="10"
                            class="mt-1 h-10 w-full rounded-lg border border-input px-3"
                            placeholder="Ex. : demande du client, ticket 1042"
                    /></label>
                    <label class="text-sm"
                        ><span class="font-medium">Référence de ticket</span
                        ><input
                            v-model="support.ticket_reference"
                            class="mt-1 h-10 w-full rounded-lg border border-input px-3"
                    /></label>
                    <label class="text-sm"
                        ><span class="font-medium">Durée</span
                        ><select v-model="support.minutes" :class="select" class="mt-1">
                            <option :value="15">15 min</option>
                            <option :value="30">30 min</option>
                            <option :value="60">1 h</option>
                            <option :value="120">2 h</option>
                        </select></label
                    >
                    <Button type="submit" :disabled="support.processing">Ouvrir l'accès</Button>
                    <p v-if="support.errors.reason" class="text-sm text-destructive md:col-span-4">
                        {{ support.errors.reason }}
                    </p>
                </form>
            </section>
        </div>

        <!-- Établissements -->
        <section v-else-if="tab === 'etablissements'" class="overflow-hidden rounded-xl border border-border bg-card">
            <ul class="divide-y divide-border">
                <li v-for="e in establishments" :key="e.ulid" class="flex flex-wrap items-center gap-3 px-4 py-3">
                    <div class="min-w-48 flex-1">
                        <p class="font-semibold">{{ e.name }}</p>
                        <p class="text-xs text-muted-foreground">{{ e.type }} · {{ e.city }} ({{ e.country }})</p>
                    </div>
                    <StatusBadge :tone="e.active ? 'success' : 'neutral'" :label="e.active ? 'Actif' : 'Inactif'" />
                    <p v-if="e.hours" class="w-full text-xs text-muted-foreground">
                        Horaires :
                        <template v-if="e.hours.length"
                            ><span v-for="h in e.hours" :key="`${h.day}${h.opens}`" class="mr-2"
                                >{{ days[h.day] }} {{ h.opens.slice(0, 5) }}–{{ h.closes.slice(0, 5) }}</span
                            ></template
                        ><template v-else>non renseignés</template>
                    </p>
                </li>
            </ul>
            <p v-if="!supportAccess" class="border-t border-border bg-muted/40 px-4 py-2 text-xs text-muted-foreground">
                Détail (horaires, affectations) visible uniquement sous accès support temporaire.
            </p>
        </section>

        <!-- Utilisateurs -->
        <section v-else-if="tab === 'utilisateurs'" class="overflow-x-auto rounded-xl border border-border bg-card">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="bg-muted/60 text-left text-xs text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2.5">Nom</th>
                        <th class="px-3 py-2.5">Rôle</th>
                        <th class="px-3 py-2.5">Statut</th>
                        <th class="px-4 py-2.5 text-right">Dernière connexion</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-for="m in members" :key="m.user_ulid">
                        <td class="px-4 py-2.5">
                            <Link
                                :href="`/super-admin/utilisateurs/${m.user_ulid}`"
                                class="font-semibold text-admin hover:underline"
                                >{{ m.name }}</Link><span class="block text-xs text-muted-foreground">{{
                                m.email
                            }}</span>
                        </td>
                        <td class="px-3 py-2.5">{{ m.role }}</td>
                        <td class="px-3 py-2.5">
                            <StatusBadge
                                :tone="m.active ? 'success' : 'neutral'"
                                :label="m.active ? 'Actif' : 'Désactivé'"
                            />
                        </td>
                        <td class="px-4 py-2.5 text-right text-muted-foreground">
                            {{ m.last_login_at ? relativeTime(m.last_login_at) : 'Jamais' }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>

        <!-- Abonnement -->
        <div v-else-if="tab === 'abonnement'" class="grid gap-4 lg:grid-cols-3">
            <section
                class="rounded-xl border border-border bg-card p-4 lg:col-span-2"
                data-testid="current-subscription"
            >
                <template v-if="subscription">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-xs text-muted-foreground">
                                Offre en cours (conditions figées, version {{ subscription.plan_version }})
                            </p>
                            <h2 class="font-display text-2xl font-extrabold text-admin">
                                {{ subscription.plan_name }}
                            </h2>
                            <p class="mt-1 text-sm">
                                {{ subscription.cycle_label }} ·
                                {{
                                    subscription.cycle === 'free'
                                        ? 'Gratuit'
                                        : formatMoney(subscription.price_minor, subscription.currency)
                                }}
                            </p>
                        </div>
                        <StatusBadge :status="subscription.status" :label="subscription.status_label" />
                    </div>
                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                        <div>
                            <dt class="text-xs text-muted-foreground">Fin d'essai</dt>
                            <dd class="font-medium">{{ formatDate(subscription.trial_ends_at) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Échéance</dt>
                            <dd class="font-medium">{{ formatDate(subscription.current_period_end) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">Impayé depuis</dt>
                            <dd class="font-medium">{{ formatDate(subscription.past_due_since) }}</dd>
                        </div>
                    </dl>
                    <div
                        v-if="subscription.plan_version < subscription.plan_current_version"
                        class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-status-info-soft p-3 text-sm text-status-info"
                    >
                        <span
                            >L'offre est passée en version {{ subscription.plan_current_version }}. Ce contrat garde ses
                            conditions jusqu'à application explicite.</span
                        >
                        <Button size="sm" variant="outline" @click="act('appliquer-version')"
                            >Appliquer la version actuelle</Button
                        >
                    </div>
                    <div
                        class="mt-4 flex flex-wrap gap-2 border-t border-border pt-4"
                        data-testid="subscription-actions"
                    >
                        <Button
                            v-if="['active', 'past_due', 'trialing'].includes(subscription.status)"
                            @click="act('renouveler')"
                            >{{
                                subscription.status === 'trialing'
                                    ? 'Convertir en abonnement actif'
                                    : 'Enregistrer un renouvellement'
                            }}</Button
                        >
                        <Button v-if="subscription.status === 'suspended'" @click="act('reactiver')">Réactiver</Button>
                        <ReasonDialog
                            v-if="['active', 'past_due', 'trialing'].includes(subscription.status)"
                            title="Suspendre l'abonnement"
                            description="L'abonnement passe en statut suspendu. Les données ne sont pas modifiées."
                            :action="`/super-admin/abonnements/${subscription.ulid}/suspendre`"
                            confirm-label="Suspendre"
                        >
                            <Button variant="outline">Suspendre</Button>
                        </ReasonDialog>
                        <ReasonDialog
                            title="Résilier l'abonnement"
                            description="La résiliation est définitive pour ce contrat. Un nouvel abonnement pourra être attribué ensuite."
                            :action="`/super-admin/abonnements/${subscription.ulid}/resilier`"
                            confirm-label="Résilier"
                        >
                            <Button variant="outline" class="text-destructive">Résilier</Button>
                        </ReasonDialog>
                    </div>
                    <p class="mt-3 text-xs text-muted-foreground">
                        Aucun paiement réel n'est effectué : les renouvellements sont des enregistrements
                        administratifs.
                    </p>
                </template>
                <template v-else>
                    <h2 class="font-display text-lg font-bold text-admin">Attribuer un abonnement</h2>
                    <form
                        class="mt-3 grid gap-3 sm:grid-cols-3 sm:items-end"
                        data-testid="assign-subscription"
                        @submit.prevent="assign.post(`${base}/abonnement`, { preserveScroll: true })"
                    >
                        <label class="text-sm"
                            ><span class="font-medium">Offre</span
                            ><select v-model="assign.plan" :class="select" class="mt-1">
                                <option v-for="p in plans" :key="p.ulid" :value="p.ulid">{{ p.name }}</option>
                            </select></label
                        >
                        <label class="text-sm"
                            ><span class="font-medium">Cycle</span
                            ><select v-model="assign.billing_cycle" :class="select" class="mt-1">
                                <option v-for="c in cycles" :key="c.value" :value="c.value">{{ c.label }}</option>
                            </select></label
                        >
                        <label class="text-sm"
                            ><span class="font-medium">Essai (jours)</span
                            ><input
                                v-model="assign.trial_days"
                                type="number"
                                min="0"
                                max="365"
                                placeholder="Durée de l'offre"
                                class="mt-1 h-10 w-full rounded-lg border border-input px-3"
                        /></label>
                        <p v-for="(e, k) in assign.errors" :key="k" class="text-sm text-destructive sm:col-span-3">
                            {{ e }}
                        </p>
                        <Button type="submit" class="sm:col-span-3 sm:justify-self-start" :disabled="assign.processing"
                            >Attribuer</Button
                        >
                    </form>
                </template>
            </section>
            <section
                v-if="subscription && !['canceled', 'expired'].includes(subscription.status)"
                class="rounded-xl border border-border bg-card p-4"
            >
                <h2 class="font-display text-lg font-bold text-admin">Changer d'offre</h2>
                <p class="mt-1 text-xs text-muted-foreground">
                    Les quotas s'appliquent immédiatement. En cas de réduction, rien n'est supprimé.
                </p>
                <form
                    class="mt-3 flex flex-col gap-3"
                    @submit.prevent="
                        change.post(`/super-admin/abonnements/${subscription.ulid}/offre`, { preserveScroll: true })
                    "
                >
                    <select v-model="change.plan" :class="select" aria-label="Nouvelle offre">
                        <option v-for="p in plans" :key="p.ulid" :value="p.ulid">{{ p.name }}</option>
                    </select>
                    <select v-model="change.billing_cycle" :class="select" aria-label="Cycle">
                        <option v-for="c in cycles" :key="c.value" :value="c.value">{{ c.label }}</option>
                    </select>
                    <p v-for="(e, k) in change.errors" :key="k" class="text-sm text-destructive">{{ e }}</p>
                    <Button type="submit" variant="outline" :disabled="change.processing">Changer d'offre</Button>
                </form>
            </section>
            <section class="rounded-xl border border-border bg-card p-4 lg:col-span-3">
                <h2 class="mb-2 font-display text-lg font-bold text-admin">Historique</h2>
                <ol v-if="events.length" class="divide-y divide-border text-sm" data-testid="subscription-events">
                    <li
                        v-for="e in events"
                        :key="e.id"
                        class="flex flex-wrap items-baseline justify-between gap-2 py-2"
                    >
                        <span
                            ><span class="font-medium">{{ eventLabel[e.type] ?? e.type }}</span
                            ><span v-if="e.to" class="text-muted-foreground"> → {{ e.to }}</span
                            ><span v-if="e.user" class="text-xs text-muted-foreground"> · {{ e.user }}</span></span
                        >
                        <time class="text-xs text-muted-foreground">{{ formatDate(e.at, true) }}</time>
                    </li>
                </ol>
                <p v-else class="text-sm text-muted-foreground">Aucun événement.</p>
                <p v-if="subscriptionHistory.length > 1" class="mt-3 text-xs text-muted-foreground">
                    {{ subscriptionHistory.length }} contrats au total pour cette organisation.
                </p>
            </section>
        </div>

        <!-- Facturation -->
        <section
            v-else-if="tab === 'facturation'"
            class="flex flex-col items-center rounded-xl border border-dashed border-border bg-card px-6 py-14 text-center"
        >
            <Receipt class="size-8 text-muted-foreground" aria-hidden="true" />
            <h2 class="mt-3 font-display text-lg font-bold text-admin">Facturation à venir</h2>
            <p class="mt-1 max-w-md text-sm text-muted-foreground">
                Les factures PDF et les encaissements (Stripe, Orange Money, Wave, Moov Money) seront disponibles avec
                le module de paiement. Aucun paiement réel n'est traité à ce jour.
            </p>
        </section>

        <!-- Modules -->
        <section v-else-if="tab === 'modules'" class="rounded-xl border border-border bg-card p-4">
            <p class="mb-3 text-sm text-muted-foreground">
                Fonctionnalités incluses dans les conditions de l'abonnement en cours{{
                    subscription ? ` (${subscription.plan_name})` : ''
                }}.
            </p>
            <ul class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3" data-testid="modules">
                <li
                    v-for="f in features"
                    :key="f.value"
                    class="flex items-center gap-2 rounded-lg border px-3 py-2 text-sm"
                    :class="
                        subscription?.features.includes(f.value)
                            ? 'border-status-success/30 bg-status-success-soft text-status-success'
                            : 'border-border text-muted-foreground'
                    "
                >
                    <component
                        :is="subscription?.features.includes(f.value) ? Check : Minus"
                        class="size-4"
                        aria-hidden="true"
                    />{{ f.label }}
                </li>
            </ul>
        </section>

        <!-- Intégrations -->
        <div v-else-if="tab === 'integrations'" class="grid gap-3 lg:grid-cols-2">
            <section
                v-for="i in integrations.filter((x) => x.availability === 'available')"
                :key="i.key"
                class="rounded-xl border border-border bg-card p-4"
                :data-testid="`integration-${i.key}`"
            >
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="font-semibold">{{ i.name }}</h2>
                        <p class="text-xs text-muted-foreground">{{ i.description }}</p>
                    </div>
                    <StatusBadge :status="i.status" :label="INTEGRATION_LABELS[i.status] ?? i.status" />
                </div>
                <p v-if="i.blocker" class="mt-3 rounded-md bg-muted px-3 py-2 text-xs text-muted-foreground">
                    {{ i.blocker }}
                </p>
                <form
                    v-else
                    class="mt-3 flex flex-col gap-2"
                    @submit.prevent="
                        router.post(
                            `${base}/integrations/${i.key}`,
                            { config: configs[i.key] },
                            { preserveScroll: true },
                        )
                    "
                >
                    <label v-for="field in i.fields" :key="field.key" class="text-sm">
                        <span class="font-medium">{{ field.label }}</span>
                        <input
                            v-model="(configs[i.key] as Record<string, string>)[field.key]"
                            :type="field.secret ? 'password' : 'text'"
                            autocomplete="off"
                            :placeholder="
                                field.secret && field.is_set ? '•••••• (défini — laisser vide pour conserver)' : ''
                            "
                            class="mt-1 h-10 w-full rounded-lg border border-input px-3"
                        />
                    </label>
                    <div class="flex gap-2">
                        <Button type="submit" size="sm">Enregistrer</Button
                        ><Button
                            v-if="i.ulid && i.status !== 'revoked'"
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="router.delete(`/super-admin/integrations/${i.ulid}`, { preserveScroll: true })"
                            >Révoquer</Button
                        >
                    </div>
                </form>
                <ul v-if="i.logs.length" class="mt-3 border-t border-border pt-2 text-xs text-muted-foreground">
                    <li v-for="(l, n) in i.logs" :key="n">{{ formatDate(l.at, true) }} — {{ l.message }}</li>
                </ul>
            </section>
            <p class="text-xs text-muted-foreground lg:col-span-2">
                Connecteurs prévus (paiements, stocks, RH, hôtellerie, comptabilité, CRM) : visibles dans le catalogue
                des intégrations. Aucune connexion réelle n'est établie à ce stade.
            </p>
        </div>

        <!-- Historique -->
        <section v-else class="overflow-hidden rounded-xl border border-border bg-card">
            <ol class="divide-y divide-border text-sm" data-testid="history">
                <li
                    v-for="h in history"
                    :key="h.id"
                    class="flex flex-wrap items-baseline justify-between gap-2 px-4 py-2.5"
                >
                    <span
                        ><span class="font-medium">{{ h.label }}</span
                        ><span v-if="h.user" class="text-xs text-muted-foreground"> · {{ h.user }}</span></span
                    >
                    <span class="text-xs text-muted-foreground"
                        >{{ formatDate(h.at, true) }}<template v-if="h.ip"> · {{ h.ip }}</template></span
                    >
                </li>
            </ol>
            <p v-if="!history.length" class="px-4 py-10 text-center text-sm text-muted-foreground">Aucun événement.</p>
        </section>
    </SuperAdminLayout>
</template>
