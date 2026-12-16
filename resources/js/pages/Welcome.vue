<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Check, Mail, MapPin, MessageCircle, Phone } from '@lucide/vue';
import { computed } from 'vue';

import AppLogo from '@/components/AppLogo.vue';
import { Button } from '@/components/ui/button';
import { formatMoney, limitLabel } from '@/lib/format';

interface Link2 {
    label: string;
    href: string;
}
interface Site {
    appearance: { brand_name: string; brand_color: string; accent_color: string };
    home: {
        hero_title: string;
        hero_text: string;
        primary_cta_label: string;
        secondary_cta_label: string;
        show_ticket: boolean;
    };
    roles: { title: string; text: string; items: { name: string; text: string }[] };
    features: { title: string; available: string[]; upcoming: string[] };
    pricing: { title: string; text: string | null };
    integrations: { title: string; text: string; items: string[] };
    testimonials: { title: string; items: { quote: string; author: string; role: string | null; company: string }[] };
    faq: { title: string; items: { question: string; answer: string }[] };
    contact: {
        title: string;
        email: string | null;
        phone: string | null;
        whatsapp: string | null;
        address: string | null;
        socials: Record<string, string | null>;
    };
    cta: { title: string; label: string };
    seo: { title: string; description: string; indexable: boolean };
    navigation: { menu: Link2[]; footer_text: string | null; footer_links: Link2[] };
    layout: { order: string[]; hidden: string[] };
    media: { logo: string | null; favicon: string | null; hero: string | null; og: string | null };
}
interface Plan {
    code: string;
    name: string;
    description: string | null;
    currency: string;
    price_monthly_minor: number | null;
    price_yearly_minor: number | null;
    trial_days: number;
    limits: Record<string, number | null>;
    features: string[];
}

const props = defineProps<{ site: Site; plans: Plan[]; preview: boolean }>();

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));
const s = computed(() => props.site);
const sections = computed(() => s.value.layout.order.filter((k) => !s.value.layout.hidden.includes(k)));
const themeStyle = computed(() => ({
    '--brand-night': s.value.appearance.brand_color,
    '--brand-accent': s.value.appearance.accent_color,
}));
const signupHref = computed(() => (isAuthenticated.value ? '/app' : '/inscription'));

/** Exemple illustratif : montants entiers en francs CFA (XOF, sans décimales). */
const ticket = [
    { label: 'Poulet braisé', qty: 2, price: 3500 },
    { label: 'Attiéké poisson', qty: 1, price: 2500 },
    { label: 'Jus de bissap', qty: 3, price: 500 },
];
const total = ticket.reduce((sum, line) => sum + line.qty * line.price, 0);
const mobileMoney = 6000;
const fcfa = (amount: number) => `${amount.toLocaleString('fr-FR').replace(/[\u202f\u00a0]/g, ' ')} F`;
const year = new Date().getFullYear();
const socials = computed(() =>
    Object.entries(s.value.contact.socials).filter((e): e is [string, string] => Boolean(e[1])),
);
const socialLabel: Record<string, string> = {
    facebook: 'Facebook',
    instagram: 'Instagram',
    linkedin: 'LinkedIn',
    tiktok: 'TikTok',
    x: 'X',
};
const isExternal = (href: string) =>
    href.startsWith('https://') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('#');
</script>

<template>
    <Head :title="s.seo.title">
        <meta head-key="description" name="description" :content="s.seo.description" />
        <meta head-key="og:title" property="og:title" :content="s.seo.title" />
        <meta head-key="og:description" property="og:description" :content="s.seo.description" />
        <meta v-if="s.media.og" head-key="og:image" property="og:image" :content="s.media.og" />
        <meta v-if="!s.seo.indexable || preview" head-key="robots" name="robots" content="noindex, nofollow" />
        <link v-if="s.media.favicon" head-key="favicon" rel="icon" :href="s.media.favicon" />
    </Head>

    <div class="flex min-h-dvh flex-col bg-background" :style="themeStyle">
        <div
            v-if="preview"
            class="sticky top-0 z-30 bg-brand-gold px-4 py-2 text-center text-sm font-semibold text-admin"
            data-testid="preview-banner"
        >
            Aperçu du brouillon — non visible du public.
        </div>
        <header class="bg-brand-night text-white">
            <div class="mx-auto flex h-topbar w-full max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <Link href="/" :aria-label="`${s.appearance.brand_name} — accueil`">
                    <img v-if="s.media.logo" :src="s.media.logo" :alt="s.appearance.brand_name" class="h-9 w-auto" />
                    <AppLogo v-else tone="dark" />
                </Link>
                <nav
                    aria-label="Navigation du site"
                    class="hidden items-center gap-6 text-sm text-sidebar-foreground md:flex"
                >
                    <a
                        v-for="item in s.navigation.menu"
                        :key="item.href + item.label"
                        :href="item.href"
                        class="hover:text-white"
                        >{{ item.label }}</a
                    >
                </nav>
                <div class="flex items-center gap-2">
                    <Button v-if="isAuthenticated" as-child variant="accent" data-testid="cta-header"
                        ><Link href="/app">Mon espace</Link></Button
                    >
                    <template v-else>
                        <Link
                            href="/connexion"
                            class="hidden px-3 text-sm font-medium text-sidebar-foreground hover:text-white sm:inline"
                            >Se connecter</Link
                        >
                        <Button as-child variant="accent" data-testid="cta-header"
                            ><Link href="/inscription">Créer un compte</Link></Button
                        >
                    </template>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <!-- Hero : le ticket de caisse, objet le plus familier du métier -->
            <section class="relative overflow-hidden bg-brand-night text-white">
                <div
                    class="mx-auto grid w-full max-w-6xl gap-12 px-4 pt-10 pb-20 sm:px-6 lg:grid-cols-[1.15fr_0.85fr] lg:items-center lg:pt-16 lg:pb-28"
                >
                    <div>
                        <h1
                            class="font-display text-4xl leading-[1.05] font-extrabold tracking-tight text-balance sm:text-6xl"
                            data-testid="hero-title"
                        >
                            {{ s.home.hero_title }}
                        </h1>
                        <p class="mt-6 max-w-xl text-lg leading-relaxed text-sidebar-foreground">
                            {{ s.home.hero_text }}
                        </p>
                        <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                            <Button size="xl" variant="accent" as-child data-testid="cta-primary">
                                <Link :href="signupHref">{{
                                    isAuthenticated ? 'Ouvrir mon espace' : s.home.primary_cta_label
                                }}</Link>
                            </Button>
                            <Button
                                size="xl"
                                variant="outline"
                                class="border-white/30 bg-transparent text-white hover:bg-white/10 hover:text-white"
                                as-child
                            >
                                <a href="#fonctionnalites">{{ s.home.secondary_cta_label }}</a>
                            </Button>
                        </div>
                    </div>
                    <figure v-if="s.media.hero" class="mx-auto w-full max-w-md">
                        <img :src="s.media.hero" alt="" class="rounded-2xl shadow-2xl" />
                    </figure>
                    <figure v-else-if="s.home.show_ticket" class="mx-auto w-full max-w-xs">
                        <div class="ticket rotate-2 bg-white px-6 pt-6 pb-10 text-brand-night shadow-2xl">
                            <p class="text-center font-display text-lg font-extrabold">Saveurs Ouaga 2000</p>
                            <p class="text-center text-xs text-muted-foreground">Table 4, service du midi</p>
                            <ul class="mt-5 space-y-2 border-y border-dashed border-input py-4 text-sm">
                                <li v-for="line in ticket" :key="line.label" class="flex justify-between gap-3">
                                    <span>{{ line.qty }} × {{ line.label }}</span
                                    ><span class="tabular-nums">{{ fcfa(line.qty * line.price) }}</span>
                                </li>
                            </ul>
                            <p class="mt-4 flex justify-between font-display text-xl font-extrabold">
                                <span>Total</span
                                ><span class="tabular-nums" data-testid="ticket-total">{{ fcfa(total) }}</span>
                            </p>
                            <p class="mt-3 flex justify-between text-sm">
                                <span>Orange Money</span><span class="tabular-nums">{{ fcfa(mobileMoney) }}</span>
                            </p>
                            <p class="flex justify-between text-sm">
                                <span>Espèces</span><span class="tabular-nums">{{ fcfa(total - mobileMoney) }}</span>
                            </p>
                        </div>
                        <figcaption class="mt-6 text-center text-xs text-sidebar-muted">
                            Aperçu de la caisse tactile, en préparation.
                        </figcaption>
                    </figure>
                </div>
                <span class="absolute inset-x-0 bottom-0 h-3 weave" aria-hidden="true" />
            </section>

            <template v-for="key in sections" :key="key">
                <section
                    v-if="key === 'roles'"
                    id="metiers"
                    class="mx-auto w-full max-w-6xl px-4 py-20 sm:px-6"
                    aria-labelledby="roles-title"
                >
                    <div class="grid gap-12 lg:grid-cols-[0.8fr_1.2fr]">
                        <div>
                            <h2
                                id="roles-title"
                                class="font-display text-3xl font-bold tracking-tight text-balance text-brand-night sm:text-4xl"
                            >
                                {{ s.roles.title }}
                            </h2>
                            <p class="mt-4 text-muted-foreground">{{ s.roles.text }}</p>
                        </div>
                        <dl class="divide-y divide-border border-y border-border">
                            <div
                                v-for="role in s.roles.items"
                                :key="role.name"
                                class="grid gap-1 py-5 sm:grid-cols-[13rem_1fr] sm:gap-6"
                            >
                                <dt class="font-display text-lg font-bold text-brand-night">{{ role.name }}</dt>
                                <dd class="text-muted-foreground">{{ role.text }}</dd>
                            </div>
                        </dl>
                    </div>
                </section>

                <section
                    v-else-if="key === 'features'"
                    id="fonctionnalites"
                    class="border-t border-border bg-card"
                    aria-labelledby="features-title"
                >
                    <div class="mx-auto w-full max-w-6xl px-4 py-20 sm:px-6">
                        <h2
                            id="features-title"
                            class="max-w-2xl font-display text-3xl font-bold tracking-tight text-balance text-brand-night sm:text-4xl"
                        >
                            {{ s.features.title }}
                        </h2>
                        <div class="mt-12 grid gap-10 md:grid-cols-2" data-testid="features">
                            <div>
                                <h3 class="flex items-center gap-3 text-lg font-semibold text-brand">
                                    <span class="size-2.5 rounded-full bg-brand" aria-hidden="true" />Disponible
                                </h3>
                                <ul class="mt-5 space-y-3">
                                    <li
                                        v-for="item in s.features.available"
                                        :key="item"
                                        class="border-l-2 border-brand pl-4"
                                    >
                                        {{ item }}
                                    </li>
                                </ul>
                            </div>
                            <div>
                                <h3 class="flex items-center gap-3 text-lg font-semibold text-brand-accent">
                                    <span class="size-2.5 rounded-full bg-brand-accent" aria-hidden="true" />En
                                    préparation
                                </h3>
                                <ul class="mt-5 space-y-3">
                                    <li
                                        v-for="item in s.features.upcoming"
                                        :key="item"
                                        class="border-l-2 border-brand-accent/40 pl-4 text-muted-foreground"
                                    >
                                        {{ item }}
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </section>

                <section
                    v-else-if="key === 'pricing' && plans.length"
                    id="tarifs"
                    class="mx-auto w-full max-w-6xl px-4 py-20 sm:px-6"
                    aria-labelledby="pricing-title"
                >
                    <h2
                        id="pricing-title"
                        class="max-w-2xl font-display text-3xl font-bold tracking-tight text-balance text-brand-night sm:text-4xl"
                    >
                        {{ s.pricing.title }}
                    </h2>
                    <p v-if="s.pricing.text" class="mt-4 max-w-2xl text-muted-foreground">{{ s.pricing.text }}</p>
                    <div class="mt-10 grid gap-4 md:grid-cols-2 lg:grid-cols-4" data-testid="pricing">
                        <article
                            v-for="(plan, i) in plans"
                            :key="plan.code"
                            class="flex flex-col rounded-2xl border bg-card p-5"
                            :class="i === 2 ? 'border-brand-night ring-2 ring-brand-night' : 'border-border'"
                        >
                            <h3 class="font-display text-xl font-extrabold text-brand-night">{{ plan.name }}</h3>
                            <p class="mt-1 min-h-10 text-sm text-muted-foreground">{{ plan.description }}</p>
                            <p
                                class="mt-4 font-display text-2xl font-extrabold text-brand-night tabular-nums"
                                data-testid="pricing-price"
                            >
                                <template v-if="plan.price_monthly_minor !== null"
                                    >{{ formatMoney(plan.price_monthly_minor, plan.currency)
                                    }}<span class="text-sm font-medium text-muted-foreground"> / mois</span></template
                                >
                                <template v-else>Sur devis</template>
                            </p>
                            <p v-if="plan.trial_days" class="text-xs text-muted-foreground">
                                {{ plan.trial_days }} jours d'essai
                            </p>
                            <ul class="mt-4 flex-1 space-y-1.5 text-sm">
                                <li class="flex gap-2">
                                    <Check class="mt-0.5 size-4 shrink-0 text-brand" />{{
                                        limitLabel(plan.limits.max_establishments)
                                    }}
                                    établissement(s)
                                </li>
                                <li class="flex gap-2">
                                    <Check class="mt-0.5 size-4 shrink-0 text-brand" />{{
                                        limitLabel(plan.limits.max_users)
                                    }}
                                    utilisateur(s)
                                </li>
                                <li class="flex gap-2">
                                    <Check class="mt-0.5 size-4 shrink-0 text-brand" />{{
                                        limitLabel(plan.limits.max_registers)
                                    }}
                                    caisse(s)
                                </li>
                            </ul>
                            <Button as-child class="mt-5" :variant="i === 2 ? 'accent' : 'outline'"
                                ><Link :href="signupHref">Commencer</Link></Button
                            >
                        </article>
                    </div>
                </section>

                <section
                    v-else-if="key === 'integrations'"
                    id="integrations"
                    class="mx-auto w-full max-w-6xl px-4 py-20 sm:px-6"
                    aria-labelledby="integrations-title"
                >
                    <div class="rounded-2xl bg-brand-indigo p-8 text-white sm:p-12">
                        <h2 id="integrations-title" class="font-display text-3xl font-bold tracking-tight sm:text-4xl">
                            {{ s.integrations.title }}
                        </h2>
                        <p class="mt-4 max-w-2xl text-white/85">{{ s.integrations.text }}</p>
                        <ul class="mt-8 flex flex-wrap gap-3 text-sm font-medium">
                            <li
                                v-for="name in s.integrations.items"
                                :key="name"
                                class="rounded-full border border-white/25 px-4 py-2"
                            >
                                {{ name }}
                            </li>
                        </ul>
                    </div>
                </section>

                <section
                    v-else-if="key === 'testimonials' && s.testimonials.items.length"
                    class="border-t border-border bg-card"
                    aria-labelledby="testimonials-title"
                >
                    <div class="mx-auto w-full max-w-6xl px-4 py-20 sm:px-6">
                        <h2
                            id="testimonials-title"
                            class="font-display text-3xl font-bold tracking-tight text-brand-night sm:text-4xl"
                        >
                            {{ s.testimonials.title }}
                        </h2>
                        <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                            <figure
                                v-for="t in s.testimonials.items"
                                :key="t.author + t.company"
                                class="border-l-2 border-brand-gold pl-5"
                            >
                                <blockquote class="text-lg leading-relaxed">{{ t.quote }}</blockquote>
                                <figcaption class="mt-3 text-sm">
                                    <span class="font-semibold">{{ t.author }}</span><span class="text-muted-foreground"
                                        >{{ t.role ? `, ${t.role}` : '' }} — {{ t.company }}</span
                                    >
                                </figcaption>
                            </figure>
                        </div>
                    </div>
                </section>

                <section
                    v-else-if="key === 'faq' && s.faq.items.length"
                    id="faq"
                    class="mx-auto w-full max-w-3xl px-4 py-20 sm:px-6"
                    aria-labelledby="faq-title"
                >
                    <h2
                        id="faq-title"
                        class="font-display text-3xl font-bold tracking-tight text-brand-night sm:text-4xl"
                    >
                        {{ s.faq.title }}
                    </h2>
                    <div class="mt-8 divide-y divide-border border-y border-border" data-testid="faq">
                        <details v-for="q in s.faq.items" :key="q.question" class="group py-4">
                            <summary
                                class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold"
                            >
                                {{ q.question
                                }}<span
                                    class="text-xl text-brand transition-transform group-open:rotate-45"
                                    aria-hidden="true"
                                    >+</span
                                >
                            </summary>
                            <p class="mt-3 text-muted-foreground">{{ q.answer }}</p>
                        </details>
                    </div>
                </section>

                <section
                    v-else-if="key === 'contact'"
                    id="contact"
                    class="border-t border-border bg-card"
                    aria-labelledby="contact-title"
                >
                    <div class="mx-auto grid w-full max-w-6xl gap-8 px-4 py-16 sm:px-6 md:grid-cols-2">
                        <h2 id="contact-title" class="font-display text-3xl font-bold tracking-tight text-brand-night">
                            {{ s.contact.title }}
                        </h2>
                        <ul class="flex flex-col gap-3 text-sm">
                            <li v-if="s.contact.email" class="flex items-center gap-3">
                                <Mail class="size-4 text-brand" /><a
                                    :href="`mailto:${s.contact.email}`"
                                    class="hover:underline"
                                    >{{ s.contact.email }}</a
                                >
                            </li>
                            <li v-if="s.contact.phone" class="flex items-center gap-3">
                                <Phone class="size-4 text-brand" />{{ s.contact.phone }}
                            </li>
                            <li v-if="s.contact.whatsapp" class="flex items-center gap-3">
                                <MessageCircle class="size-4 text-brand" />WhatsApp : {{ s.contact.whatsapp }}
                            </li>
                            <li v-if="s.contact.address" class="flex items-center gap-3">
                                <MapPin class="size-4 text-brand" />{{ s.contact.address }}
                            </li>
                            <li v-if="socials.length" class="flex flex-wrap gap-3 pt-2">
                                <a
                                    v-for="[net, url] in socials"
                                    :key="net"
                                    :href="url"
                                    rel="noopener"
                                    target="_blank"
                                    class="font-medium text-brand hover:underline"
                                    >{{ socialLabel[net] ?? net }}</a
                                >
                            </li>
                        </ul>
                    </div>
                </section>

                <section v-else-if="key === 'cta'" class="border-t border-border" aria-labelledby="cta-title">
                    <div
                        class="mx-auto flex w-full max-w-6xl flex-col items-start gap-6 px-4 py-16 sm:px-6 md:flex-row md:items-center md:justify-between"
                    >
                        <h2
                            id="cta-title"
                            class="max-w-xl font-display text-2xl font-bold text-brand-night sm:text-3xl"
                        >
                            {{ s.cta.title }}
                        </h2>
                        <Button size="xl" as-child
                            ><Link :href="signupHref">{{
                                isAuthenticated ? 'Ouvrir mon espace' : s.cta.label
                            }}</Link></Button
                        >
                    </div>
                </section>
            </template>
        </main>

        <footer class="relative bg-brand-night text-sm text-sidebar-foreground">
            <span class="absolute inset-x-0 top-0 h-1.5 weave" aria-hidden="true" />
            <div
                class="mx-auto flex w-full max-w-6xl flex-col gap-4 px-4 pt-10 pb-8 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
                <AppLogo tone="dark" />
                <nav
                    v-if="s.navigation.footer_links.length"
                    aria-label="Liens du pied de page"
                    class="flex flex-wrap gap-4"
                >
                    <template v-for="l in s.navigation.footer_links" :key="l.href">
                        <a v-if="isExternal(l.href)" :href="l.href" class="hover:text-white">{{ l.label }}</a>
                        <Link v-else :href="l.href" class="hover:text-white">{{ l.label }}</Link>
                    </template>
                </nav>
                <p>© {{ year }} ECOM TOUCH. {{ s.navigation.footer_text }}</p>
            </div>
        </footer>
    </div>
</template>

<style scoped>
/* Bord dentelé du ticket thermique. */
.ticket {
    mask: conic-gradient(from -45deg at bottom, #0000, #000 1deg 89deg, #0000 90deg) 50% / 12px 100%;
}

@media (prefers-reduced-motion: no-preference) {
    .ticket {
        animation: ticket-in 700ms ease-out;
    }
}

@keyframes ticket-in {
    from {
        opacity: 0;
        transform: translateY(24px) rotate(6deg);
    }
}
</style>
