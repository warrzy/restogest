<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { CalendarX, Pencil, Plus, Power, Trash2, UserMinus, Users } from '@lucide/vue';
import { ref } from 'vue';

import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import TextField from '@/components/form/TextField.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';

interface Slot {
    weekday: number;
    opens_at: string;
    closes_at: string;
}

const props = defineProps<{
    establishment: {
        ulid: string;
        name: string;
        type_label: string;
        address: string;
        city: string;
        country: string;
        currency: string;
        timezone: string;
        locale: string;
        phone: string | null;
        is_active: boolean;
        services: string[];
        price_display: string;
        uses_table_management: boolean;
        uses_inventory: boolean;
        opening_hours: Slot[];
        closure_days: { id: number; date: string; reason: string | null }[];
    };
    members: { ulid: string; name: string; email: string; role: string; via: string; can_unassign: boolean }[];
    assignable: { ulid: string; label: string }[];
    can: { update: boolean; toggle: boolean; assign: boolean };
}>();

const base = `/app/etablissements/${props.establishment.ulid}`;
const days = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

const hoursForm = useForm({ hours: props.establishment.opening_hours.map((h) => ({ ...h })) as Slot[] });
const editingHours = ref(false);
function addSlot(weekday: number): void {
    hoursForm.hours.push({ weekday, opens_at: '08:00', closes_at: '22:00' });
}
function removeSlot(index: number): void {
    hoursForm.hours.splice(index, 1);
}
function saveHours(): void {
    hoursForm.put(`${base}/horaires`, { preserveScroll: true, onSuccess: () => (editingHours.value = false) });
}

const closureForm = useForm({ date: '', reason: '' });
const assignForm = useForm({ membership: '' });
const today = new Date().toISOString().slice(0, 10);
const formatDay = (iso: string) =>
    new Date(`${iso}T00:00:00`).toLocaleDateString('fr-FR', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
</script>

<template>
    <AppLayout
        :title="establishment.name"
        :breadcrumbs="[{ label: 'Établissements', href: '/app/etablissements' }, { label: establishment.name }]"
    >
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center gap-3">
                <Badge v-if="establishment.is_active" class="bg-success text-white" data-testid="establishment-status"
                    >Actif</Badge
                >
                <Badge v-else variant="outline" data-testid="establishment-status">Désactivé</Badge>
                <span class="text-sm text-muted-foreground"
                    >{{ establishment.type_label }} · {{ establishment.address }}, {{ establishment.city }},
                    {{ establishment.country }}</span
                >
                <div class="ml-auto flex gap-2">
                    <Button v-if="can.update" as-child variant="outline" data-testid="establishment-edit"
                        ><Link :href="`${base}/modifier`"><Pencil aria-hidden="true" /> Modifier</Link></Button
                    >
                    <ConfirmDialog
                        v-if="can.toggle"
                        :title="
                            establishment.is_active ? 'Désactiver cet établissement ?' : 'Réactiver cet établissement ?'
                        "
                        :description="
                            establishment.is_active
                                ? 'Il ne pourra plus être sélectionné comme établissement actif. Ses données sont conservées.'
                                : 'Il redeviendra sélectionnable par les collaborateurs affectés.'
                        "
                        :confirm-label="establishment.is_active ? 'Désactiver' : 'Réactiver'"
                        :destructive="establishment.is_active"
                        @confirm="router.post(`${base}/statut`, {}, { preserveScroll: true })"
                    >
                        <Button
                            :variant="establishment.is_active ? 'outline' : 'default'"
                            data-testid="establishment-toggle"
                        >
                            <Power aria-hidden="true" /> {{ establishment.is_active ? 'Désactiver' : 'Réactiver' }}
                        </Button>
                    </ConfirmDialog>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader><CardTitle>Configuration</CardTitle></CardHeader>
                    <CardContent>
                        <dl class="grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-muted-foreground">Services</dt>
                                <dd>{{ establishment.services.join(', ') || 'Aucun' }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Prix affichés</dt>
                                <dd>{{ establishment.price_display.toUpperCase() }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Gestion des tables</dt>
                                <dd>{{ establishment.uses_table_management ? 'Oui' : 'Non' }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Gestion des stocks</dt>
                                <dd>{{ establishment.uses_inventory ? 'Oui' : 'Non' }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Devise</dt>
                                <dd>{{ establishment.currency }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Fuseau horaire</dt>
                                <dd>{{ establishment.timezone }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Téléphone</dt>
                                <dd>{{ establishment.phone ?? '—' }}</dd>
                            </div>
                        </dl>
                    </CardContent>
                </Card>

                <Card data-testid="opening-hours">
                    <CardHeader class="flex-row items-start justify-between">
                        <div>
                            <CardTitle>Horaires d'ouverture</CardTitle
                            ><CardDescription
                                >Plusieurs plages par jour possibles ; une fermeture après minuit est
                                acceptée.</CardDescription
                            >
                        </div>
                        <Button
                            v-if="can.update && !editingHours"
                            variant="outline"
                            size="sm"
                            data-testid="hours-edit"
                            @click="editingHours = true"
                            >Modifier</Button
                        >
                    </CardHeader>
                    <CardContent>
                        <ul class="flex flex-col gap-2 text-sm">
                            <li
                                v-for="(day, index) in days"
                                :key="day"
                                class="flex flex-wrap items-center gap-2 border-b border-border pb-2 last:border-0"
                            >
                                <span class="w-24 font-medium">{{ day }}</span>
                                <template v-if="!editingHours">
                                    <span
                                        v-if="!establishment.opening_hours.some((h) => h.weekday === index + 1)"
                                        class="text-muted-foreground"
                                        >Fermé</span
                                    >
                                    <span
                                        v-for="slot in establishment.opening_hours.filter(
                                            (h) => h.weekday === index + 1,
                                        )"
                                        :key="slot.opens_at"
                                        >{{ slot.opens_at }}–{{ slot.closes_at }}</span
                                    >
                                </template>
                                <template v-else>
                                    <span
                                        v-for="(slot, slotIndex) in hoursForm.hours"
                                        v-show="slot.weekday === index + 1"
                                        :key="slotIndex"
                                        class="flex items-center gap-1"
                                    >
                                        <input
                                            v-model="slot.opens_at"
                                            type="time"
                                            class="h-9 rounded-md border border-input bg-card px-2"
                                            :aria-label="`${day} ouverture`"
                                        />
                                        –
                                        <input
                                            v-model="slot.closes_at"
                                            type="time"
                                            class="h-9 rounded-md border border-input bg-card px-2"
                                            :aria-label="`${day} fermeture`"
                                        />
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            type="button"
                                            :aria-label="`Supprimer la plage du ${day}`"
                                            @click="removeSlot(slotIndex)"
                                            ><Trash2
                                        /></Button>
                                    </span>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        type="button"
                                        :data-testid="`hours-add-${index + 1}`"
                                        @click="addSlot(index + 1)"
                                        ><Plus /> Plage</Button
                                    >
                                </template>
                            </li>
                        </ul>
                        <p
                            v-if="Object.keys(hoursForm.errors).length"
                            class="mt-2 text-sm text-destructive"
                            role="alert"
                        >
                            Vérifiez les horaires saisis (format HH:MM, ouverture différente de la fermeture).
                        </p>
                        <div v-if="editingHours" class="mt-4 flex gap-2">
                            <Button :disabled="hoursForm.processing" data-testid="hours-save" @click="saveHours"
                                >Enregistrer</Button
                            >
                            <Button
                                variant="outline"
                                @click="
                                    editingHours = false;
                                    hoursForm.reset();
                                "
                                >Annuler</Button
                            >
                        </div>
                    </CardContent>
                </Card>

                <Card data-testid="closure-days">
                    <CardHeader><CardTitle>Jours de fermeture exceptionnelle</CardTitle></CardHeader>
                    <CardContent class="flex flex-col gap-4">
                        <EmptyState
                            v-if="!establishment.closure_days.length"
                            :icon="CalendarX"
                            title="Aucune fermeture prévue"
                        />
                        <ul v-else class="divide-y divide-border text-sm">
                            <li
                                v-for="closure in establishment.closure_days"
                                :key="closure.id"
                                class="flex items-center justify-between gap-2 py-2"
                            >
                                <span
                                    ><span class="font-medium capitalize">{{ formatDay(closure.date) }}</span
                                    ><span v-if="closure.reason" class="text-muted-foreground">
                                        — {{ closure.reason }}</span
                                    ></span
                                >
                                <Button
                                    v-if="can.update"
                                    variant="ghost"
                                    size="icon-sm"
                                    :aria-label="`Supprimer la fermeture du ${closure.date}`"
                                    @click="router.delete(`${base}/fermetures/${closure.id}`, { preserveScroll: true })"
                                    ><Trash2
                                /></Button>
                            </li>
                        </ul>
                        <form
                            v-if="can.update"
                            class="grid gap-3 sm:grid-cols-[auto_1fr_auto] sm:items-end"
                            @submit.prevent="
                                closureForm.post(`${base}/fermetures`, {
                                    preserveScroll: true,
                                    onSuccess: () => closureForm.reset(),
                                })
                            "
                        >
                            <label class="flex flex-col gap-1.5 text-sm font-medium"
                                >Date<input
                                    v-model="closureForm.date"
                                    type="date"
                                    :min="today"
                                    required
                                    class="h-11 rounded-md border border-input bg-card px-3"
                                    data-testid="closure-date"
                            /></label>
                            <TextField id="reason" v-model="closureForm.reason" label="Motif (facultatif)" />
                            <Button type="submit" :disabled="closureForm.processing" data-testid="closure-add"
                                >Ajouter</Button
                            >
                        </form>
                        <p v-if="closureForm.errors.date" class="text-sm text-destructive" role="alert">
                            {{ closureForm.errors.date }}
                        </p>
                    </CardContent>
                </Card>

                <Card data-testid="establishment-members">
                    <CardHeader
                        ><CardTitle>Collaborateurs</CardTitle
                        ><CardDescription>Personnes ayant accès à cet établissement.</CardDescription></CardHeader
                    >
                    <CardContent class="flex flex-col gap-4">
                        <EmptyState v-if="!members.length" :icon="Users" title="Aucun collaborateur" />
                        <ul v-else class="divide-y divide-border text-sm">
                            <li
                                v-for="member in members"
                                :key="member.ulid"
                                class="flex items-center justify-between gap-2 py-2"
                            >
                                <span class="min-w-0"
                                    ><span class="block truncate font-medium">{{ member.name }}</span
                                    ><span class="block truncate text-xs text-muted-foreground"
                                        >{{ member.role
                                        }}{{ member.via === 'organization' ? ' · toute l’organisation' : '' }}</span
                                    ></span
                                >
                                <ConfirmDialog
                                    v-if="member.can_unassign"
                                    title="Retirer l'affectation ?"
                                    :description="`${member.name} n'aura plus accès à cet établissement.`"
                                    confirm-label="Retirer"
                                    destructive
                                    @confirm="
                                        router.delete(`${base}/affectations/${member.ulid}`, { preserveScroll: true })
                                    "
                                >
                                    <Button variant="ghost" size="icon-sm" :aria-label="`Retirer ${member.name}`"
                                        ><UserMinus
                                    /></Button>
                                </ConfirmDialog>
                            </li>
                        </ul>
                        <form
                            v-if="can.assign && assignable.length"
                            class="flex gap-2"
                            @submit.prevent="
                                assignForm.post(`${base}/affectations`, {
                                    preserveScroll: true,
                                    onSuccess: () => assignForm.reset(),
                                })
                            "
                        >
                            <select
                                v-model="assignForm.membership"
                                required
                                aria-label="Collaborateur à affecter"
                                class="h-11 min-w-0 flex-1 rounded-md border border-input bg-card px-3 text-sm"
                                data-testid="assign-select"
                            >
                                <option value="" disabled>Affecter un collaborateur…</option>
                                <option v-for="m in assignable" :key="m.ulid" :value="m.ulid">{{ m.label }}</option>
                            </select>
                            <Button
                                type="submit"
                                :disabled="!assignForm.membership || assignForm.processing"
                                data-testid="assign-submit"
                                >Affecter</Button
                            >
                        </form>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
