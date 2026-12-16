<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import AppLogo from '@/components/AppLogo.vue';
import { Button } from '@/components/ui/button';

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));

/** Responsabilités et ce que chacun retrouve dans son espace. */
const roles = [
    {
        name: 'Propriétaire',
        text: 'Tous vos établissements, vos équipes et leurs droits, depuis un seul compte. Vous décidez qui voit quoi.',
    },
    {
        name: "Responsable d'établissement",
        text: 'Les horaires, les fermetures, les services et l’équipe de vos sites, sans accès aux autres.',
    },
    {
        name: 'Caissier et serveur',
        text: 'Uniquement les écrans utiles au service, sur tablette ou téléphone, avec des boutons pensés pour le tactile.',
    },
    {
        name: 'Comptable',
        text: 'Les rapports et les exports, sans pouvoir modifier l’exploitation.',
    },
];

const available = [
    'Création du compte et de l’organisation en cinq étapes',
    'Plusieurs restaurants et établissements par organisation',
    'Invitation des collaborateurs et neuf rôles prêts à l’emploi',
    'Horaires d’ouverture, jours de fermeture et services par site',
    'Données de chaque organisation strictement séparées',
];

const upcoming = [
    'Caisse tactile en francs CFA, paiements Mobile Money et mixtes',
    'Commandes, tables et écran cuisine',
    'Catalogue, menus QR code et stocks',
    'Fonctionnement hors connexion',
    'Liaison avec KORI CAISSE, NABA TRANS et WAGESSE',
];

const integrations = ['KORI CAISSE', 'NABA TRANS', 'WAGESSE', 'Mobile Money', 'Imprimantes de tickets'];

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
</script>

<template>
    <Head title="Logiciel de gestion pour restaurants et maquis" />

    <div class="flex min-h-dvh flex-col bg-background">
        <header class="bg-brand-night text-white">
            <div class="mx-auto flex h-topbar w-full max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <Link href="/" aria-label="NABA RESTO — accueil"><AppLogo tone="dark" /></Link>
                <nav
                    aria-label="Navigation du site"
                    class="hidden items-center gap-6 text-sm text-sidebar-foreground md:flex"
                >
                    <a href="#metiers" class="hover:text-white">Pour qui</a>
                    <a href="#fonctionnalites" class="hover:text-white">Fonctionnalités</a>
                    <a href="#integrations" class="hover:text-white">Intégrations</a>
                </nav>
                <div class="flex items-center gap-2">
                    <Button v-if="isAuthenticated" as-child variant="accent" data-testid="cta-header">
                        <Link href="/app">Mon espace</Link>
                    </Button>
                    <template v-else>
                        <Link
                            href="/connexion"
                            class="hidden px-3 text-sm font-medium text-sidebar-foreground hover:text-white sm:inline"
                        >
                            Se connecter
                        </Link>
                        <Button as-child variant="accent" data-testid="cta-header">
                            <Link href="/inscription">Créer un compte</Link>
                        </Button>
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
                            Du maquis au groupe de restaurants, tout votre service en un seul endroit.
                        </h1>
                        <p class="mt-6 max-w-xl text-lg leading-relaxed text-sidebar-foreground">
                            NABA RESTO réunit vos établissements, votre équipe et bientôt votre caisse, en francs CFA et
                            avec le Mobile Money, sur ordinateur, tablette et téléphone.
                        </p>
                        <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                            <Button size="xl" variant="accent" as-child data-testid="cta-primary">
                                <Link :href="isAuthenticated ? '/app' : '/inscription'">
                                    {{ isAuthenticated ? 'Ouvrir mon espace' : 'Créer mon compte' }}
                                </Link>
                            </Button>
                            <Button
                                size="xl"
                                variant="outline"
                                class="border-white/30 bg-transparent text-white hover:bg-white/10 hover:text-white"
                                as-child
                            >
                                <a href="#fonctionnalites">Voir ce qui est disponible</a>
                            </Button>
                        </div>
                    </div>

                    <figure class="mx-auto w-full max-w-xs">
                        <div class="ticket rotate-2 bg-white px-6 pt-6 pb-10 text-brand-night shadow-2xl">
                            <p class="text-center font-display text-lg font-extrabold">Saveurs Ouaga 2000</p>
                            <p class="text-center text-xs text-muted-foreground">Table 4, service du midi</p>
                            <ul class="mt-5 space-y-2 border-y border-dashed border-input py-4 text-sm">
                                <li v-for="line in ticket" :key="line.label" class="flex justify-between gap-3">
                                    <span>{{ line.qty }} × {{ line.label }}</span>
                                    <span class="tabular-nums">{{ fcfa(line.qty * line.price) }}</span>
                                </li>
                            </ul>
                            <p class="mt-4 flex justify-between font-display text-xl font-extrabold">
                                <span>Total</span>
                                <span class="tabular-nums" data-testid="ticket-total">{{ fcfa(total) }}</span>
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

            <section id="metiers" class="mx-auto w-full max-w-6xl px-4 py-20 sm:px-6" aria-labelledby="roles-title">
                <div class="grid gap-12 lg:grid-cols-[0.8fr_1.2fr]">
                    <div>
                        <h2
                            id="roles-title"
                            class="font-display text-3xl font-bold tracking-tight text-balance text-brand-night sm:text-4xl"
                        >
                            Chacun voit ce dont il a besoin, rien de plus.
                        </h2>
                        <p class="mt-4 text-muted-foreground">
                            Les droits sont attribués par rôle et par établissement. Un caissier de Koulouba ne voit pas
                            la caisse de Bobo-Dioulasso.
                        </p>
                    </div>
                    <dl class="divide-y divide-border border-y border-border">
                        <div
                            v-for="role in roles"
                            :key="role.name"
                            class="grid gap-1 py-5 sm:grid-cols-[13rem_1fr] sm:gap-6"
                        >
                            <dt class="font-display text-lg font-bold text-brand-night">{{ role.name }}</dt>
                            <dd class="text-muted-foreground">{{ role.text }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section id="fonctionnalites" class="border-t border-border bg-card" aria-labelledby="features-title">
                <div class="mx-auto w-full max-w-6xl px-4 py-20 sm:px-6">
                    <h2
                        id="features-title"
                        class="max-w-2xl font-display text-3xl font-bold tracking-tight text-balance text-brand-night sm:text-4xl"
                    >
                        Ce que vous pouvez faire aujourd'hui, et ce qui arrive.
                    </h2>
                    <div class="mt-12 grid gap-10 md:grid-cols-2" data-testid="features">
                        <div>
                            <h3 class="flex items-center gap-3 text-lg font-semibold text-brand">
                                <span class="size-2.5 rounded-full bg-brand" aria-hidden="true" />Disponible
                            </h3>
                            <ul class="mt-5 space-y-3">
                                <li v-for="item in available" :key="item" class="border-l-2 border-brand pl-4">
                                    {{ item }}
                                </li>
                            </ul>
                        </div>
                        <div>
                            <h3 class="flex items-center gap-3 text-lg font-semibold text-brand-accent">
                                <span class="size-2.5 rounded-full bg-brand-accent" aria-hidden="true" />En préparation
                            </h3>
                            <ul class="mt-5 space-y-3">
                                <li
                                    v-for="item in upcoming"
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
                id="integrations"
                class="mx-auto w-full max-w-6xl px-4 py-20 sm:px-6"
                aria-labelledby="integrations-title"
            >
                <div class="rounded-2xl bg-brand-indigo p-8 text-white sm:p-12">
                    <h2 id="integrations-title" class="font-display text-3xl font-bold tracking-tight sm:text-4xl">
                        Conçu pour se connecter à vos outils.
                    </h2>
                    <p class="mt-4 max-w-2xl text-white/85">
                        NABA RESTO est construit autour d'une API. Les liaisons avec KORI CAISSE, NABA TRANS et WAGESSE,
                        ainsi qu'avec les opérateurs Mobile Money, sont prévues dans la feuille de route ; aucune n'est
                        encore active.
                    </p>
                    <ul class="mt-8 flex flex-wrap gap-3 text-sm font-medium">
                        <li
                            v-for="name in integrations"
                            :key="name"
                            class="rounded-full border border-white/25 px-4 py-2"
                        >
                            {{ name }}
                        </li>
                    </ul>
                </div>
            </section>

            <section class="border-t border-border" aria-labelledby="cta-title">
                <div
                    class="mx-auto flex w-full max-w-6xl flex-col items-start gap-6 px-4 py-16 sm:px-6 md:flex-row md:items-center md:justify-between"
                >
                    <h2 id="cta-title" class="max-w-xl font-display text-2xl font-bold text-brand-night sm:text-3xl">
                        Créez votre organisation et votre premier établissement en quelques minutes.
                    </h2>
                    <Button size="xl" as-child>
                        <Link :href="isAuthenticated ? '/app' : '/inscription'">
                            {{ isAuthenticated ? 'Ouvrir mon espace' : 'Créer mon compte' }}
                        </Link>
                    </Button>
                </div>
            </section>
        </main>

        <footer class="relative bg-brand-night text-sm text-sidebar-foreground">
            <span class="absolute inset-x-0 top-0 h-1.5 weave" aria-hidden="true" />
            <div
                class="mx-auto flex w-full max-w-6xl flex-col gap-4 px-4 pt-10 pb-8 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
                <AppLogo tone="dark" />
                <p>© {{ year }} ECOM TOUCH. Logiciel en développement, sans certification fiscale à ce jour.</p>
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
