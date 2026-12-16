<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { FlaskConical, Plug, RotateCw, Send } from '@lucide/vue';
import { ref } from 'vue';

import Pagination from '@/components/admin/Pagination.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import { MAIL_LABELS } from '@/components/admin/statuses';
import CheckboxField from '@/components/form/CheckboxField.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import SuperAdminLayout from '@/layouts/SuperAdminLayout.vue';
import { formatDate } from '@/lib/format';
import type { Paginated } from '@/types/global';

const props = defineProps<{
    smtp: {
        host: string;
        port: number;
        encryption: string;
        username: string | null;
        from_address: string | null;
        from_name: string;
        reply_to: string | null;
        sandbox: boolean;
        password_set: boolean;
    };
    configured: boolean;
    templates: { key: string; label: string }[];
    logs: Paginated<{
        id: number;
        to: string;
        subject: string | null;
        template: string | null;
        status: string;
        sandbox: boolean;
        error: string | null;
        attempts: number;
        at: string;
    }>;
    queue: { connection: string; failed: { uuid: string; queue: string; failed_at: string; error: string }[] };
    filters: { statut: string | null };
}>();

const form = useForm({
    host: props.smtp.host,
    port: props.smtp.port,
    encryption: props.smtp.encryption,
    username: props.smtp.username ?? '',
    password: '',
    clear_password: false,
    from_address: props.smtp.from_address ?? '',
    from_name: props.smtp.from_name,
    reply_to: props.smtp.reply_to ?? '',
    sandbox: props.smtp.sandbox,
});
const test = useForm({ to: props.smtp.reply_to ?? '' });
const preview = ref(props.templates[0]?.key ?? 'welcome');
const save = () =>
    form.put('/super-admin/emails/smtp', {
        preserveScroll: true,
        onSuccess: () => form.reset('password', 'clear_password'),
    });
</script>

<template>
    <SuperAdminLayout
        title="E-mails et SMTP"
        subtitle="Messagerie transactionnelle (Hostinger). MailerLite reste un outil marketing séparé, configuré dans les intégrations."
    >
        <template #actions>
            <StatusBadge
                :tone="smtp.sandbox ? 'warning' : configured ? 'success' : 'danger'"
                :label="
                    smtp.sandbox
                        ? 'Sandbox : aucun envoi externe'
                        : configured
                          ? 'Envoi réel actif'
                          : 'Configuration incomplète'
                "
            />
        </template>

        <div class="grid gap-4 xl:grid-cols-5">
            <form
                class="flex flex-col gap-4 rounded-xl border border-border bg-card p-4 xl:col-span-3"
                data-testid="smtp-form"
                @submit.prevent="save"
            >
                <h2 class="font-display text-lg font-bold text-admin">Serveur SMTP</h2>
                <div class="grid gap-3 sm:grid-cols-[1fr_7rem_10rem]">
                    <TextField id="host" v-model="form.host" label="Serveur" required :error="form.errors.host" />
                    <TextField
                        id="port"
                        v-model="form.port as unknown as string"
                        label="Port"
                        type="number"
                        required
                        :error="form.errors.port"
                    />
                    <label class="text-sm"
                        ><span class="font-medium">Chiffrement</span
                        ><select
                            v-model="form.encryption"
                            class="mt-1.5 h-11 w-full rounded-md border border-input px-2"
                        >
                            <option value="ssl">TLS implicite (465)</option>
                            <option value="tls">STARTTLS (587)</option>
                        </select></label
                    >
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <TextField
                        id="username"
                        v-model="form.username"
                        label="Identifiant (adresse complète)"
                        type="email"
                        autocomplete="off"
                        :error="form.errors.username"
                    />
                    <div>
                        <TextField
                            id="password"
                            v-model="form.password"
                            label="Mot de passe"
                            type="password"
                            autocomplete="new-password"
                            :placeholder="
                                smtp.password_set ? '•••••••• (défini — laisser vide pour conserver)' : 'Non défini'
                            "
                        />
                        <label
                            v-if="smtp.password_set"
                            class="mt-1 flex items-center gap-1.5 text-xs text-muted-foreground"
                            ><input v-model="form.clear_password" type="checkbox" class="size-3.5" />Effacer le mot de
                            passe enregistré</label
                        >
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <TextField
                        id="from_address"
                        v-model="form.from_address"
                        label="Adresse d'expédition"
                        type="email"
                        :error="form.errors.from_address"
                    />
                    <TextField id="from_name" v-model="form.from_name" label="Nom d'expéditeur" required />
                    <TextField
                        id="reply_to"
                        v-model="form.reply_to"
                        label="Adresse de réponse"
                        type="email"
                        :error="form.errors.reply_to"
                    />
                </div>
                <CheckboxField
                    id="sandbox"
                    v-model="form.sandbox"
                    label="Mode sandbox"
                    description="Les messages sont capturés et listés dans l'historique, sans aucun envoi externe. À désactiver uniquement avec les identifiants réels."
                />
                <p class="text-xs text-muted-foreground">
                    Le mot de passe est chiffré en base et n'est jamais réaffiché.
                </p>
                <div class="flex flex-wrap gap-2">
                    <Button type="submit" :disabled="form.processing" data-testid="smtp-save">Enregistrer</Button>
                    <Button
                        type="button"
                        variant="outline"
                        @click="router.post('/super-admin/emails/test-connexion', {}, { preserveScroll: true })"
                        ><Plug />Tester la connexion</Button
                    >
                </div>
            </form>

            <div class="flex flex-col gap-4 xl:col-span-2">
                <form
                    class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                    data-testid="smtp-test-send"
                    @submit.prevent="test.post('/super-admin/emails/test-envoi', { preserveScroll: true })"
                >
                    <h2 class="flex items-center gap-2 font-display text-lg font-bold text-admin">
                        <FlaskConical class="size-4.5" />Envoi de test
                    </h2>
                    <TextField
                        id="to"
                        v-model="test.to"
                        label="Destinataire"
                        type="email"
                        required
                        :error="test.errors.to"
                    />
                    <Button type="submit" variant="outline" :disabled="test.processing"
                        ><Send />{{ smtp.sandbox ? "Simuler l'envoi" : 'Envoyer un test' }}</Button
                    >
                </form>
                <section class="flex flex-col gap-2 rounded-xl border border-border bg-card p-4">
                    <h2 class="font-display text-lg font-bold text-admin">Modèles HTML</h2>
                    <select
                        v-model="preview"
                        class="h-10 rounded-md border border-input px-2 text-sm"
                        aria-label="Modèle"
                    >
                        <option v-for="t in templates" :key="t.key" :value="t.key">{{ t.label }}</option>
                    </select>
                    <iframe
                        :src="`/super-admin/emails/modeles/${preview}`"
                        title="Aperçu du modèle"
                        class="h-80 w-full rounded-lg border border-border bg-white"
                        sandbox=""
                        data-testid="template-preview"
                    />
                </section>
            </div>
        </div>

        <section class="mt-4 rounded-xl border border-border bg-card">
            <div class="flex flex-wrap items-center justify-between gap-2 px-4 pt-4 pb-2">
                <h2 class="font-display text-lg font-bold text-admin">Historique des envois</h2>
                <div class="flex gap-1 text-sm">
                    <button
                        v-for="[v, l] in [
                            ['', 'Tous'],
                            ['sent', 'Envoyés'],
                            ['failed', 'Échecs'],
                            ['sending', 'En cours'],
                        ]"
                        :key="v"
                        type="button"
                        class="rounded-full border px-3 py-1"
                        :class="(filters.statut ?? '') === v ? 'border-admin bg-admin text-white' : 'border-border'"
                        @click="
                            router.get('/super-admin/emails', v ? { statut: v } : {}, {
                                preserveScroll: true,
                                preserveState: true,
                            })
                        "
                    >
                        {{ l }}
                    </button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm" data-testid="mail-logs">
                    <thead class="bg-muted/60 text-left text-xs text-muted-foreground">
                        <tr>
                            <th class="px-4 py-2">Date</th>
                            <th class="px-3 py-2">Destinataire</th>
                            <th class="px-3 py-2">Objet</th>
                            <th class="px-3 py-2">Modèle</th>
                            <th class="px-4 py-2">Statut</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        <tr v-for="l in logs.data" :key="l.id">
                            <td class="px-4 py-2 whitespace-nowrap text-muted-foreground">
                                {{ formatDate(l.at, true) }}
                            </td>
                            <td class="px-3 py-2">{{ l.to }}</td>
                            <td class="px-3 py-2">
                                {{ l.subject
                                }}<span v-if="l.error" class="block text-xs text-status-danger">{{ l.error }}</span>
                            </td>
                            <td class="px-3 py-2 text-muted-foreground">{{ l.template ?? '—' }}</td>
                            <td class="px-4 py-2">
                                <span class="flex flex-wrap gap-1"
                                    ><StatusBadge
                                        :status="l.status"
                                        :label="MAIL_LABELS[l.status] ?? l.status" /><StatusBadge
                                        v-if="l.sandbox"
                                        tone="warning"
                                        label="Sandbox"
                                /></span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p v-if="!logs.data.length" class="px-4 py-8 text-center text-sm text-muted-foreground">
                    Aucun envoi enregistré.
                </p>
            </div>
            <div class="px-4 py-3">
                <Pagination :links="logs.links" :from="logs.from" :to="logs.to" :total="logs.total" />
            </div>
        </section>

        <section class="mt-4 rounded-xl border border-border bg-card p-4">
            <h2 class="font-display text-lg font-bold text-admin">File d'attente « {{ queue.connection }} »</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Les e-mails partent en arrière-plan : 3 tentatives (après 1, 5 puis 15 minutes) avant passage en échec.
            </p>
            <ul v-if="queue.failed.length" class="mt-3 divide-y divide-border text-sm">
                <li
                    v-for="j in queue.failed"
                    :key="j.uuid"
                    class="flex flex-wrap items-center justify-between gap-2 py-2"
                >
                    <span
                        ><span class="font-medium">{{ formatDate(j.failed_at, true) }}</span> — {{ j.error }}</span
                    >
                    <Button
                        size="sm"
                        variant="outline"
                        @click="
                            router.post(`/super-admin/emails/echecs/${j.uuid}/relancer`, {}, { preserveScroll: true })
                        "
                        ><RotateCw />Relancer</Button
                    >
                </li>
            </ul>
            <p v-else class="mt-3 text-sm text-muted-foreground">Aucun envoi en échec.</p>
        </section>
    </SuperAdminLayout>
</template>
