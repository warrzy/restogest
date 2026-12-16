<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Check, Eye, EyeOff, Plus } from '@lucide/vue';

import StatusBadge from '@/components/admin/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import SuperAdminLayout from '@/layouts/SuperAdminLayout.vue';
import { formatMoney, limitLabel } from '@/lib/format';

interface Plan {
    ulid: string;
    code: string;
    name: string;
    description: string | null;
    currency: string;
    price_monthly_minor: number | null;
    price_yearly_minor: number | null;
    trial_days: number;
    limits: Record<string, number | null>;
    features: string[];
    is_active: boolean;
    is_public: boolean;
    version: number;
    subscriptions_count: number;
    outdated_count: number;
}

const props = defineProps<{ plans: Plan[]; features: { value: string; label: string }[] }>();
const featureLabel = (v: string) => props.features.find((f) => f.value === v)?.label ?? v;
const limits = [
    ['max_establishments', 'Établissements', ''],
    ['max_users', 'Utilisateurs', ''],
    ['max_registers', 'Caisses', ''],
    ['max_products', 'Produits', ''],
    ['storage_mb', 'Stockage', ' Mo'],
] as const;
</script>

<template>
    <SuperAdminLayout
        title="Offres commerciales"
        subtitle="Source unique des tarifs affichés sur le site. Modifier une offre ne change jamais un contrat en cours."
    >
        <template #actions>
            <Button as-child
                ><Link href="/super-admin/offres/nouvelle"><Plus />Nouvelle offre</Link></Button
            >
        </template>
        <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-4" data-testid="plans">
            <article
                v-for="p in plans"
                :key="p.ulid"
                class="flex flex-col rounded-xl border bg-card"
                :class="p.is_active ? 'border-border' : 'border-dashed border-border opacity-80'"
            >
                <div class="border-b border-border p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="font-display text-xl font-extrabold text-admin">{{ p.name }}</h2>
                            <p class="text-xs text-muted-foreground">{{ p.code }} · version {{ p.version }}</p>
                        </div>
                        <div class="flex flex-col items-end gap-1">
                            <StatusBadge
                                :tone="p.is_active ? 'success' : 'neutral'"
                                :label="p.is_active ? 'Active' : 'Inactive'"
                            />
                            <span class="flex items-center gap-1 text-xs text-muted-foreground"
                                ><component :is="p.is_public ? Eye : EyeOff" class="size-3.5" />{{
                                    p.is_public ? 'Sur le site' : 'Masquée'
                                }}</span
                            >
                        </div>
                    </div>
                    <p class="mt-2 text-sm text-muted-foreground">{{ p.description }}</p>
                    <p class="mt-3 font-display text-lg font-bold text-admin tabular-nums" data-testid="plan-price">
                        {{ formatMoney(p.price_monthly_minor, p.currency)
                        }}<span v-if="p.price_monthly_minor !== null" class="text-sm font-medium text-muted-foreground">
                            / mois</span
                        >
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Annuel : {{ formatMoney(p.price_yearly_minor, p.currency) }} · essai {{ p.trial_days }} j
                    </p>
                </div>
                <dl class="grid grid-cols-2 gap-x-3 gap-y-1.5 p-4 text-sm">
                    <template v-for="[key, label, unit] in limits" :key="key">
                        <dt class="text-muted-foreground">{{ label }}</dt>
                        <dd class="text-right font-medium tabular-nums">{{ limitLabel(p.limits[key], unit) }}</dd>
                    </template>
                </dl>
                <ul class="flex-1 space-y-1 px-4 pb-4 text-xs">
                    <li v-for="f in p.features" :key="f" class="flex items-center gap-1.5">
                        <Check class="size-3.5 text-brand" aria-hidden="true" />{{ featureLabel(f) }}
                    </li>
                </ul>
                <div class="flex items-center justify-between gap-2 border-t border-border px-4 py-3 text-xs">
                    <span class="text-muted-foreground"
                        >{{ p.subscriptions_count }} abonnement(s)<template v-if="p.outdated_count">
                            · {{ p.outdated_count }} sur une version antérieure</template
                        ></span
                    >
                    <Button as-child size="sm" variant="outline"
                        ><Link :href="`/super-admin/offres/${p.ulid}`">Modifier</Link></Button
                    >
                </div>
            </article>
        </div>
    </SuperAdminLayout>
</template>
