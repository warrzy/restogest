<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Eye, EyeOff, ExternalLink, RotateCcw, Upload } from '@lucide/vue';
import { computed, ref } from 'vue';

import ListEditor from '@/components/admin/cms/ListEditor.vue';
import MediaPicker from '@/components/admin/cms/MediaPicker.vue';
import StatusBadge from '@/components/admin/StatusBadge.vue';
import CheckboxField from '@/components/form/CheckboxField.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import SuperAdminLayout from '@/layouts/SuperAdminLayout.vue';
import { formatDate, formatMoney } from '@/lib/format';

type Scalar = string | number | boolean | null;
type Data = Record<string, Scalar | Scalar[] | Record<string, Scalar>[] | Record<string, Scalar>>;
type Content = Record<string, Data>;

const props = defineProps<{
    page: string;
    pages: { key: string; label: string }[];
    content: Content;
    sectionLabels: Record<string, string>;
    state: {
        has_draft: boolean;
        draft_updated_at: string | null;
        published_at: string | null;
        published_by: string | null;
    };
    media: {
        ulid: string;
        url: string;
        name: string;
        alt: string | null;
        size: number;
        width: number | null;
        height: number | null;
        created_at: string;
    }[];
    revisions: {
        id: number;
        status: string;
        label: string | null;
        author: string | null;
        publisher: string | null;
        published_at: string | null;
        updated_at: string;
    }[];
    plans: { code: string; name: string; currency: string; price_monthly_minor: number | null }[];
}>();

const clone = <T,>(v: T): T => JSON.parse(JSON.stringify(v)) as T;
const forms = Object.fromEntries(
    Object.keys(props.content).map((s) => [s, useForm<Data>(clone(props.content[s] ?? {}))]),
);
const form = (s: string) => forms[s] as ReturnType<typeof useForm<Data>>;
const save = (s: string) => form(s).put(`/super-admin/site/sections/${s}`, { preserveScroll: true });
const errs = (s: string) => form(s).errors as Record<string, string>;

const publishLabel = ref('');
const publish = () =>
    router.post(
        '/super-admin/site/publier',
        { label: publishLabel.value || null },
        { preserveScroll: true, onSuccess: () => (publishLabel.value = '') },
    );

// Couleurs : contraste du texte blanc (WCAG) calculé en direct.
function contrast(hex: string): number {
    const lum = (h: string) => {
        const c = [1, 3, 5]
            .map((i) => parseInt(h.slice(i, i + 2), 16) / 255)
            .map((x) => (x <= 0.03928 ? x / 12.92 : ((x + 0.055) / 1.055) ** 2.4));
        return 0.2126 * (c[0] ?? 0) + 0.7152 * (c[1] ?? 0) + 0.0722 * (c[2] ?? 0);
    };
    if (!/^#[0-9a-fA-F]{6}$/.test(hex)) {
        return 0;
    }
    return 1.05 / (lum(hex) + 0.05);
}

// Médias
const upload = useForm<{ file: File | null; alt: string }>({ file: null, alt: '' });
const sendUpload = () =>
    upload.post('/super-admin/site/medias', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => upload.reset(),
    });

// Disposition
const layout = computed(() => form('layout'));
function moveSection(i: number, d: number) {
    const order = [...(layout.value.order as string[])];
    const [s] = order.splice(i, 1);
    if (s) {
        order.splice(i + d, 0, s);
        layout.value.order = order;
    }
}
function toggleHidden(s: string) {
    const hidden = layout.value.hidden as string[];
    layout.value.hidden = hidden.includes(s) ? hidden.filter((h) => h !== s) : [...hidden, s];
}
const seoTitle = computed(() => String(form('seo').title ?? ''));
const seoDescription = computed(() => String(form('seo').description ?? ''));
</script>

<template>
    <SuperAdminLayout
        title="Site internet"
        subtitle="Modifiez le site vitrine sans toucher au code : enregistrez un brouillon, prévisualisez, puis publiez."
    >
        <template #actions>
            <StatusBadge
                :status="state.has_draft ? 'draft' : 'published'"
                :label="state.has_draft ? 'Brouillon non publié' : 'À jour'"
            />
            <Button as-child variant="outline"
                ><a href="/super-admin/site/apercu" target="_blank" rel="noopener" data-testid="site-preview"
                    ><Eye />Prévisualiser</a
                ></Button
            >
            <Button
                v-if="state.has_draft"
                variant="outline"
                @click="router.delete('/super-admin/site/brouillon', { preserveScroll: true })"
                >Abandonner</Button
            >
            <Button :disabled="!state.has_draft" data-testid="site-publish" @click="publish">Publier</Button>
        </template>

        <p class="mb-4 text-xs text-muted-foreground">
            Publié
            {{
                state.published_at
                    ? `le ${formatDate(state.published_at, true)}${state.published_by ? ` par ${state.published_by}` : ''}`
                    : 'jamais (contenu par défaut en ligne)'
            }}<template v-if="state.draft_updated_at">
                · brouillon modifié le {{ formatDate(state.draft_updated_at, true) }}</template
            >
        </p>

        <div class="grid gap-4 lg:grid-cols-[14rem_1fr]">
            <nav aria-label="Sections du site" class="min-w-0 lg:sticky lg:top-20 lg:self-start">
                <ul class="flex gap-1 overflow-x-auto pb-1 lg:flex-col lg:overflow-visible">
                    <li v-for="p in pages" :key="p.key">
                        <Link
                            :href="`/super-admin/site/${p.key}`"
                            preserve-scroll
                            class="block rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap"
                            :class="page === p.key ? 'bg-admin text-white' : 'hover:bg-muted'"
                            :aria-current="page === p.key ? 'page' : undefined"
                            >{{ p.label }}</Link
                        >
                    </li>
                </ul>
            </nav>

            <div class="flex min-w-0 flex-col gap-4">
                <!-- Apparence -->
                <form
                    v-if="page === 'apparence'"
                    class="flex flex-col gap-4 rounded-xl border border-border bg-card p-4"
                    data-testid="section-appearance"
                    @submit.prevent="save('appearance')"
                >
                    <TextField
                        id="brand_name"
                        v-model="form('appearance').brand_name as string"
                        label="Nom commercial"
                        required
                        :error="errs('appearance').brand_name"
                    />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <MediaPicker
                            id="logo"
                            v-model="form('appearance').logo_media as string | null"
                            label="Logo"
                            :media="media"
                        />
                        <MediaPicker
                            id="favicon"
                            v-model="form('appearance').favicon_media as string | null"
                            label="Favicon"
                            :media="media"
                        />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div
                            v-for="[key, label] in [
                                ['brand_color', 'Couleur principale (fonds)'],
                                ['accent_color', 'Couleur d\'accent (boutons)'],
                            ]"
                            :key="key"
                        >
                            <label :for="key" class="text-sm font-semibold">{{ label }}</label>
                            <div class="mt-1.5 flex items-center gap-3">
                                <input
                                    :id="key"
                                    v-model="form('appearance')[key as string]"
                                    type="color"
                                    class="h-10 w-14 cursor-pointer rounded border border-input"
                                />
                                <input
                                    v-model="form('appearance')[key as string]"
                                    class="h-10 w-28 rounded-md border border-input px-2 font-mono text-sm"
                                    :aria-label="`${label} (hexadécimal)`"
                                />
                                <span
                                    class="rounded px-2 py-1 text-xs font-semibold text-white"
                                    :style="{ background: String(form('appearance')[key as string]) }"
                                    >Aa {{ contrast(String(form('appearance')[key as string])).toFixed(1) }}:1</span
                                >
                            </div>
                            <p
                                class="mt-1 text-xs"
                                :class="
                                    contrast(String(form('appearance')[key as string])) < 4.5
                                        ? 'text-destructive'
                                        : 'text-muted-foreground'
                                "
                            >
                                Contraste avec le texte blanc : 4,5:1 minimum.
                            </p>
                            <p v-if="errs('appearance')[key as string]" class="text-xs text-destructive">
                                {{ errs('appearance')[key as string] }}
                            </p>
                        </div>
                    </div>
                    <Button type="submit" class="self-start" :disabled="form('appearance').processing"
                        >Enregistrer le brouillon</Button
                    >
                </form>

                <!-- Accueil -->
                <template v-else-if="page === 'accueil'">
                    <form
                        class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                        data-testid="section-home"
                        @submit.prevent="save('home')"
                    >
                        <h2 class="font-display text-lg font-bold text-admin">En-tête (hero)</h2>
                        <TextField
                            id="hero_title"
                            v-model="form('home').hero_title as string"
                            label="Titre principal"
                            required
                            :error="errs('home').hero_title"
                        />
                        <label class="text-sm"
                            ><span class="font-medium">Texte d'introduction</span
                            ><textarea
                                v-model="form('home').hero_text as string"
                                rows="3"
                                class="mt-1.5 w-full rounded-md border border-input px-3 py-2"
                            />
                        </label>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <TextField
                                id="primary_cta_label"
                                v-model="form('home').primary_cta_label as string"
                                label="Bouton principal"
                                required
                            />
                            <TextField
                                id="secondary_cta_label"
                                v-model="form('home').secondary_cta_label as string"
                                label="Bouton secondaire"
                                required
                            />
                        </div>
                        <CheckboxField
                            id="show_ticket"
                            v-model="form('home').show_ticket as boolean"
                            label="Afficher le ticket de caisse illustratif"
                        />
                        <MediaPicker
                            id="hero_media"
                            v-model="form('home').hero_media as string | null"
                            label="Image à la place du ticket (facultatif)"
                            :media="media"
                        />
                        <Button type="submit" class="self-start" :disabled="form('home').processing"
                            >Enregistrer le brouillon</Button
                        >
                    </form>
                    <form
                        class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                        @submit.prevent="save('roles')"
                    >
                        <h2 class="font-display text-lg font-bold text-admin">Pour qui</h2>
                        <TextField id="roles_title" v-model="form('roles').title as string" label="Titre" required />
                        <label class="text-sm"
                            ><span class="font-medium">Texte</span
                            ><textarea
                                v-model="form('roles').text as string"
                                rows="2"
                                class="mt-1.5 w-full rounded-md border border-input px-3 py-2"
                            />
                        </label>
                        <ListEditor
                            id="items"
                            v-model="form('roles').items as Record<string, unknown>[]"
                            legend="Profils"
                            :fields="[
                                { key: 'name', label: 'Profil' },
                                { key: 'text', label: 'Description', type: 'textarea' },
                            ]"
                            :blank="() => ({ name: '', text: '' })"
                            :errors="errs('roles')"
                            :max="8"
                            add-label="Ajouter un profil"
                        />
                        <Button type="submit" class="self-start">Enregistrer le brouillon</Button>
                    </form>
                    <form
                        class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                        @submit.prevent="save('cta')"
                    >
                        <h2 class="font-display text-lg font-bold text-admin">Appel final</h2>
                        <div class="grid gap-3 sm:grid-cols-[1fr_16rem]">
                            <TextField id="cta_title" v-model="form('cta').title as string" label="Titre" required />
                            <TextField id="cta_label" v-model="form('cta').label as string" label="Bouton" required />
                        </div>
                        <Button type="submit" class="self-start">Enregistrer le brouillon</Button>
                    </form>
                </template>

                <!-- Fonctionnalités -->
                <template v-else-if="page === 'fonctionnalites'">
                    <form
                        class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                        @submit.prevent="save('features')"
                    >
                        <TextField
                            id="features_title"
                            v-model="form('features').title as string"
                            label="Titre"
                            required
                        />
                        <div class="grid gap-4 lg:grid-cols-2">
                            <ListEditor
                                id="available"
                                v-model="form('features').available as string[]"
                                legend="Disponible"
                                :blank="() => ''"
                                :errors="errs('features')"
                                add-label="Ajouter une fonctionnalité"
                            />
                            <ListEditor
                                id="upcoming"
                                v-model="form('features').upcoming as string[]"
                                legend="En préparation"
                                :blank="() => ''"
                                :errors="errs('features')"
                                add-label="Ajouter une fonctionnalité"
                            />
                        </div>
                        <Button type="submit" class="self-start">Enregistrer le brouillon</Button>
                    </form>
                    <form
                        class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                        @submit.prevent="save('integrations')"
                    >
                        <h2 class="font-display text-lg font-bold text-admin">Intégrations</h2>
                        <TextField
                            id="integrations_title"
                            v-model="form('integrations').title as string"
                            label="Titre"
                            required
                        />
                        <label class="text-sm"
                            ><span class="font-medium">Texte</span
                            ><textarea
                                v-model="form('integrations').text as string"
                                rows="3"
                                class="mt-1.5 w-full rounded-md border border-input px-3 py-2"
                            />
                        </label>
                        <ListEditor
                            id="integration_items"
                            v-model="form('integrations').items as string[]"
                            legend="Pastilles"
                            :blank="() => ''"
                        />
                        <Button type="submit" class="self-start">Enregistrer le brouillon</Button>
                    </form>
                </template>

                <!-- Tarifs -->
                <form
                    v-else-if="page === 'tarifs'"
                    class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                    @submit.prevent="save('pricing')"
                >
                    <TextField
                        id="pricing_title"
                        v-model="form('pricing').title as string"
                        label="Titre de la section"
                        required
                    />
                    <label class="text-sm"
                        ><span class="font-medium">Texte</span
                        ><textarea
                            v-model="form('pricing').text as string"
                            rows="2"
                            class="mt-1.5 w-full rounded-md border border-input px-3 py-2"
                        />
                    </label>
                    <div class="rounded-lg bg-muted p-3 text-sm">
                        <p class="font-semibold">Offres affichées (source unique : module Offres)</p>
                        <ul class="mt-2 grid gap-1 sm:grid-cols-2">
                            <li v-for="p in plans" :key="p.code" class="flex justify-between gap-2">
                                <span>{{ p.name }}</span><span class="text-muted-foreground tabular-nums">{{
                                    formatMoney(p.price_monthly_minor, p.currency)
                                }}</span>
                            </li>
                        </ul>
                        <Link
                            href="/super-admin/offres"
                            class="mt-2 inline-block font-medium text-brand hover:underline"
                            >Gérer les offres et leurs tarifs</Link
                        >
                    </div>
                    <Button type="submit" class="self-start">Enregistrer le brouillon</Button>
                </form>

                <!-- Témoignages -->
                <form
                    v-else-if="page === 'temoignages'"
                    class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                    data-testid="section-testimonials"
                    @submit.prevent="save('testimonials')"
                >
                    <p class="rounded-lg bg-status-warning-soft p-3 text-sm text-status-warning">
                        Uniquement des témoignages réels, avec l'accord écrit du client. Aucun témoignage fictif n'est
                        publié.
                    </p>
                    <TextField
                        id="testimonials_title"
                        v-model="form('testimonials').title as string"
                        label="Titre"
                        required
                    />
                    <ListEditor
                        id="items"
                        v-model="form('testimonials').items as Record<string, unknown>[]"
                        legend="Témoignages"
                        :fields="[
                            { key: 'quote', label: 'Témoignage', type: 'textarea' },
                            { key: 'author', label: 'Nom' },
                            { key: 'role', label: 'Fonction' },
                            { key: 'company', label: 'Établissement' },
                            {
                                key: 'consent',
                                label: 'Témoignage réel, accord écrit du client obtenu',
                                type: 'checkbox',
                            },
                        ]"
                        :blank="() => ({ quote: '', author: '', role: '', company: '', consent: false })"
                        :errors="errs('testimonials')"
                        add-label="Ajouter un témoignage"
                    />
                    <Button type="submit" class="self-start">Enregistrer le brouillon</Button>
                </form>

                <!-- FAQ -->
                <form
                    v-else-if="page === 'faq'"
                    class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                    @submit.prevent="save('faq')"
                >
                    <TextField id="faq_title" v-model="form('faq').title as string" label="Titre" required />
                    <ListEditor
                        id="items"
                        v-model="form('faq').items as Record<string, unknown>[]"
                        legend="Questions"
                        :fields="[
                            { key: 'question', label: 'Question' },
                            { key: 'answer', label: 'Réponse', type: 'textarea' },
                        ]"
                        :blank="() => ({ question: '', answer: '' })"
                        :errors="errs('faq')"
                        :max="20"
                        add-label="Ajouter une question"
                    />
                    <Button type="submit" class="self-start">Enregistrer le brouillon</Button>
                </form>

                <!-- Contact -->
                <form
                    v-else-if="page === 'contact'"
                    class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                    @submit.prevent="save('contact')"
                >
                    <TextField id="contact_title" v-model="form('contact').title as string" label="Titre" required />
                    <div class="grid gap-3 sm:grid-cols-2">
                        <TextField
                            id="contact_email"
                            v-model="form('contact').email as string"
                            label="E-mail"
                            type="email"
                            :error="errs('contact').email"
                        />
                        <TextField id="contact_phone" v-model="form('contact').phone as string" label="Téléphone" />
                        <TextField
                            id="contact_whatsapp"
                            v-model="form('contact').whatsapp as string"
                            label="WhatsApp"
                        />
                        <TextField id="contact_address" v-model="form('contact').address as string" label="Adresse" />
                    </div>
                    <fieldset class="grid gap-3 sm:grid-cols-2">
                        <legend class="mb-1 text-sm font-semibold">Réseaux sociaux (liens https)</legend>
                        <TextField
                            v-for="net in ['facebook', 'instagram', 'linkedin', 'tiktok', 'x']"
                            :id="`social_${net}`"
                            :key="net"
                            v-model="(form('contact').socials as Record<string, string | null>)[net]"
                            :label="net === 'x' ? 'X' : net.charAt(0).toUpperCase() + net.slice(1)"
                            placeholder="https://"
                            :error="errs('contact')[`socials.${net}`]"
                        />
                    </fieldset>
                    <p class="text-xs text-muted-foreground">
                        La section Contact est masquée par défaut : affichez-la dans « Menu et pied de page » une fois
                        les coordonnées renseignées.
                    </p>
                    <Button type="submit" class="self-start">Enregistrer le brouillon</Button>
                </form>

                <!-- Pages -->
                <form
                    v-else-if="page === 'pages'"
                    class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                    @submit.prevent="save('pages')"
                >
                    <p class="text-sm text-muted-foreground">
                        Pages libres (mentions légales, conditions…), publiées sur <code>/pages/adresse</code>. Texte
                        brut : chaque ligne vide crée un paragraphe.
                    </p>
                    <ListEditor
                        id="items"
                        v-model="form('pages').items as Record<string, unknown>[]"
                        legend="Pages"
                        :fields="[
                            { key: 'title', label: 'Titre' },
                            { key: 'slug', label: 'Adresse (ex. mentions-legales)' },
                            { key: 'body', label: 'Contenu', type: 'textarea' },
                            { key: 'published', label: 'Publiée', type: 'checkbox' },
                        ]"
                        :blank="() => ({ title: '', slug: '', body: '', published: false })"
                        :errors="errs('pages')"
                        :max="20"
                        add-label="Ajouter une page"
                    />
                    <Button type="submit" class="self-start">Enregistrer le brouillon</Button>
                </form>

                <!-- Médias -->
                <section
                    v-else-if="page === 'medias'"
                    class="flex flex-col gap-4 rounded-xl border border-border bg-card p-4"
                >
                    <form
                        class="flex flex-wrap items-end gap-3"
                        data-testid="media-upload"
                        @submit.prevent="sendUpload"
                    >
                        <label class="text-sm"
                            ><span class="font-medium">Image (PNG, JPEG, WebP, ICO — 4 Mo max)</span
                            ><input
                                type="file"
                                accept="image/png,image/jpeg,image/webp,image/x-icon"
                                required
                                class="mt-1.5 block text-sm"
                                @change="upload.file = ($event.target as HTMLInputElement).files?.[0] ?? null"
                        /></label>
                        <label class="text-sm"
                            ><span class="font-medium">Texte alternatif</span
                            ><input v-model="upload.alt" class="mt-1.5 h-10 w-56 rounded-md border border-input px-3"
                        /></label>
                        <Button type="submit" :disabled="upload.processing || !upload.file"
                            ><Upload />Téléverser</Button
                        >
                        <p v-if="upload.errors.file" class="w-full text-sm text-destructive">
                            {{ upload.errors.file }}
                        </p>
                    </form>
                    <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
                        <li v-for="m in media" :key="m.ulid" class="overflow-hidden rounded-lg border border-border">
                            <div class="flex aspect-video items-center justify-center bg-muted">
                                <img :src="m.url" :alt="m.alt ?? m.name" class="max-h-full max-w-full object-contain" />
                            </div>
                            <div class="flex items-center justify-between gap-1 p-2 text-xs">
                                <span class="truncate" :title="m.name">{{ m.name }}</span><button
                                    type="button"
                                    class="shrink-0 font-medium text-destructive hover:underline"
                                    @click="
                                        router.delete(`/super-admin/site/medias/${m.ulid}`, { preserveScroll: true })
                                    "
                                >
                                    Supprimer
                                </button>
                            </div>
                        </li>
                    </ul>
                    <p v-if="!media.length" class="py-6 text-center text-sm text-muted-foreground">
                        Aucune image pour le moment.
                    </p>
                </section>

                <!-- SEO -->
                <form
                    v-else-if="page === 'seo'"
                    class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                    @submit.prevent="save('seo')"
                >
                    <TextField
                        id="seo_title"
                        v-model="form('seo').title as string"
                        label="Titre de la page"
                        required
                        :hint="`${seoTitle.length}/70 caractères`"
                        :error="errs('seo').title"
                    />
                    <label class="text-sm"
                        ><span class="font-medium">Description</span
                        ><textarea
                            v-model="form('seo').description as string"
                            rows="3"
                            maxlength="170"
                            class="mt-1.5 w-full rounded-md border border-input px-3 py-2"
                        /><span class="text-xs text-muted-foreground"
                            >{{ seoDescription.length }}/170 caractères</span
                        ></label
                    >
                    <MediaPicker
                        id="og"
                        v-model="form('seo').og_media as string | null"
                        label="Image de partage (réseaux sociaux)"
                        :media="media"
                    />
                    <CheckboxField
                        id="indexable"
                        v-model="form('seo').indexable as boolean"
                        label="Autoriser l'indexation par les moteurs de recherche"
                        description="La préproduction reste toujours non indexée (en-tête serveur)."
                    />
                    <div class="rounded-lg border border-border p-3 text-sm">
                        <p class="text-xs text-muted-foreground">Aperçu dans un moteur de recherche</p>
                        <p class="mt-1 text-base text-status-info">{{ seoTitle }} · NABA RESTO</p>
                        <p class="text-muted-foreground">{{ seoDescription }}</p>
                    </div>
                    <Button type="submit" class="self-start">Enregistrer le brouillon</Button>
                </form>

                <!-- Menu, pied de page et disposition -->
                <template v-else-if="page === 'navigation'">
                    <form
                        class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                        @submit.prevent="save('layout')"
                    >
                        <h2 class="font-display text-lg font-bold text-admin">Sections visibles et ordre</h2>
                        <ol class="flex flex-col gap-1.5" data-testid="layout-order">
                            <li
                                v-for="(s, i) in layout.order as string[]"
                                :key="s"
                                class="flex items-center gap-2 rounded-lg border border-border px-3 py-2 text-sm"
                            >
                                <span class="w-6 text-xs text-muted-foreground tabular-nums">{{ i + 1 }}</span>
                                <span
                                    class="flex-1 font-medium"
                                    :class="
                                        (layout.hidden as string[]).includes(s)
                                            ? 'text-muted-foreground line-through'
                                            : ''
                                    "
                                    >{{ sectionLabels[s] ?? s }}</span
                                >
                                <button
                                    type="button"
                                    class="rounded p-1 hover:bg-muted"
                                    :aria-label="(layout.hidden as string[]).includes(s) ? 'Afficher' : 'Masquer'"
                                    @click="toggleHidden(s)"
                                >
                                    <component
                                        :is="(layout.hidden as string[]).includes(s) ? EyeOff : Eye"
                                        class="size-4"
                                    />
                                </button>
                                <button
                                    type="button"
                                    class="rounded p-1 hover:bg-muted disabled:opacity-30"
                                    :disabled="i === 0"
                                    aria-label="Monter"
                                    @click="moveSection(i, -1)"
                                >
                                    <ArrowUp class="size-4" />
                                </button>
                                <button
                                    type="button"
                                    class="rounded p-1 hover:bg-muted disabled:opacity-30"
                                    :disabled="i === (layout.order as string[]).length - 1"
                                    aria-label="Descendre"
                                    @click="moveSection(i, 1)"
                                >
                                    <ArrowDown class="size-4" />
                                </button>
                            </li>
                        </ol>
                        <Button type="submit" class="self-start">Enregistrer le brouillon</Button>
                    </form>
                    <form
                        class="flex flex-col gap-3 rounded-xl border border-border bg-card p-4"
                        @submit.prevent="save('navigation')"
                    >
                        <h2 class="font-display text-lg font-bold text-admin">Menu et pied de page</h2>
                        <ListEditor
                            id="menu"
                            v-model="form('navigation').menu as Record<string, unknown>[]"
                            legend="Liens du menu"
                            :fields="[
                                { key: 'label', label: 'Libellé' },
                                { key: 'href', label: 'Lien (#section, /chemin ou https://)' },
                            ]"
                            :blank="() => ({ label: '', href: '#' })"
                            :errors="errs('navigation')"
                            :max="8"
                            add-label="Ajouter un lien"
                        />
                        <label class="text-sm"
                            ><span class="font-medium">Texte du pied de page</span
                            ><textarea
                                v-model="form('navigation').footer_text as string"
                                rows="2"
                                class="mt-1.5 w-full rounded-md border border-input px-3 py-2"
                            />
                        </label>
                        <ListEditor
                            id="footer_links"
                            v-model="form('navigation').footer_links as Record<string, unknown>[]"
                            legend="Liens du pied de page"
                            :fields="[
                                { key: 'label', label: 'Libellé' },
                                { key: 'href', label: 'Lien' },
                            ]"
                            :blank="() => ({ label: '', href: '/' })"
                            :errors="errs('navigation')"
                            :max="10"
                            add-label="Ajouter un lien"
                        />
                        <Button type="submit" class="self-start">Enregistrer le brouillon</Button>
                    </form>
                </template>

                <!-- Historique -->
                <section
                    v-else-if="page === 'historique'"
                    class="overflow-hidden rounded-xl border border-border bg-card"
                >
                    <ol class="divide-y divide-border text-sm" data-testid="site-revisions">
                        <li v-for="r in revisions" :key="r.id" class="flex flex-wrap items-center gap-3 px-4 py-2.5">
                            <span class="w-14 text-xs text-muted-foreground tabular-nums">n° {{ r.id }}</span>
                            <StatusBadge
                                :status="r.status"
                                :label="
                                    { draft: 'Brouillon', published: 'En ligne', archived: 'Archivée' }[r.status] ??
                                    r.status
                                "
                            />
                            <span class="min-w-40 flex-1"
                                >{{
                                    r.label ??
                                    (r.published_at
                                        ? `Publiée le ${formatDate(r.published_at, true)}`
                                        : `Modifiée le ${formatDate(r.updated_at, true)}`)
                                }}<span v-if="r.publisher" class="text-xs text-muted-foreground">
                                    · {{ r.publisher }}</span
                                ></span
                            >
                            <Button
                                v-if="r.status === 'archived'"
                                size="sm"
                                variant="outline"
                                @click="router.post(`/super-admin/site/versions/${r.id}/restaurer`)"
                                ><RotateCcw />Restaurer</Button
                            >
                        </li>
                    </ol>
                    <p v-if="!revisions.length" class="px-4 py-10 text-center text-sm text-muted-foreground">
                        Aucune version enregistrée : le contenu par défaut est en ligne.
                    </p>
                </section>

                <div
                    class="flex flex-wrap items-center gap-2 rounded-xl border border-dashed border-border p-3 text-sm"
                >
                    <span class="text-muted-foreground">Prêt à mettre en ligne ?</span>
                    <input
                        v-model="publishLabel"
                        placeholder="Note de version (facultatif)"
                        aria-label="Note de version"
                        class="h-9 min-w-48 flex-1 rounded-md border border-input px-3"
                    />
                    <Button size="sm" :disabled="!state.has_draft" @click="publish">Publier le brouillon</Button>
                    <a
                        href="/"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 text-brand hover:underline"
                        >Voir le site en ligne<ExternalLink class="size-3.5"
                    /></a>
                </div>
            </div>
        </div>
    </SuperAdminLayout>
</template>
