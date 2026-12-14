<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Building2, Smartphone, WifiOff, Zap } from '@lucide/vue';

import AppLogo from '@/components/AppLogo.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';

const features = [
    {
        icon: Zap,
        title: 'Caisse rapide',
        description: 'Une interface pensée pour encaisser en quelques gestes, sur écran tactile comme sur ordinateur.',
    },
    {
        icon: Smartphone,
        title: 'Espèces, carte et Mobile Money',
        description: 'Des paiements simples ou mixtes, en franc CFA (XOF) comme dans d’autres devises.',
    },
    {
        icon: Building2,
        title: 'Plusieurs établissements',
        description: 'Une organisation, plusieurs restaurants, des droits adaptés à chaque équipe.',
    },
    {
        icon: WifiOff,
        title: 'Pensé pour le terrain',
        description: 'Une architecture préparée pour le travail hors ligne et les connexions instables.',
    },
];
</script>

<template>
    <Head title="Logiciel de gestion de restaurants" />

    <div class="flex min-h-dvh flex-col bg-background">
        <header class="border-b border-border bg-card">
            <div class="mx-auto flex h-topbar w-full max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <Link href="/" aria-label="RestoGest — accueil"><AppLogo /></Link>
                <Button as-child data-testid="cta-header">
                    <Link href="/app">
                        <span class="hidden sm:inline">Espace de gestion</span>
                        <span class="sm:hidden">Ouvrir</span>
                        <ArrowRight aria-hidden="true" />
                    </Link>
                </Button>
            </div>
        </header>

        <main class="flex-1">
            <section class="mx-auto w-full max-w-6xl px-4 py-14 sm:px-6 sm:py-20 lg:py-24">
                <div class="max-w-3xl">
                    <Badge variant="outline" class="mb-5 border-brand-accent/30 bg-brand-accent-soft text-brand-accent">
                        Version de développement
                    </Badge>
                    <h1
                        class="text-3xl leading-tight font-bold tracking-tight text-foreground sm:text-5xl"
                        data-testid="hero-title"
                    >
                        La gestion de votre restaurant, <span class="text-brand">simple et fiable</span>.
                    </h1>
                    <p class="mt-5 max-w-2xl text-base leading-relaxed text-muted-foreground sm:text-lg">
                        RestoGest réunit la caisse, la salle, la cuisine, les stocks et le suivi de vos ventes dans un
                        seul outil, conçu pour les restaurants d’Afrique de l’Ouest et de l’espace francophone.
                    </p>
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                        <Button size="lg" as-child data-testid="cta-primary">
                            <Link href="/app">
                                Accéder à l’espace de gestion
                                <ArrowRight aria-hidden="true" />
                            </Link>
                        </Button>
                        <Button size="lg" variant="outline" as-child>
                            <a href="#fonctionnalites">Découvrir les fonctionnalités</a>
                        </Button>
                    </div>
                </div>
            </section>

            <section id="fonctionnalites" class="border-t border-border bg-card" aria-labelledby="features-title">
                <div class="mx-auto w-full max-w-6xl px-4 py-14 sm:px-6 sm:py-16">
                    <h2 id="features-title" class="text-2xl font-semibold tracking-tight text-foreground">
                        Ce que RestoGest prépare pour vous
                    </h2>
                    <p class="mt-2 text-muted-foreground">
                        Les modules sont livrés progressivement ; consultez la feuille de route du projet.
                    </p>
                    <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" data-testid="features">
                        <li v-for="feature in features" :key="feature.title">
                            <Card class="h-full gap-3 bg-background shadow-none">
                                <CardHeader class="gap-3">
                                    <span
                                        class="flex size-10 items-center justify-center rounded-lg bg-brand-soft text-brand"
                                        aria-hidden="true"
                                    >
                                        <component :is="feature.icon" class="size-5" />
                                    </span>
                                    <CardTitle class="text-base">{{ feature.title }}</CardTitle>
                                </CardHeader>
                                <CardContent>
                                    <CardDescription class="leading-relaxed">{{ feature.description }}</CardDescription>
                                </CardContent>
                            </Card>
                        </li>
                    </ul>
                </div>
            </section>
        </main>

        <footer class="border-t border-border">
            <div
                class="mx-auto flex w-full max-w-6xl flex-col gap-2 px-4 py-6 text-sm text-muted-foreground sm:flex-row sm:justify-between sm:px-6"
            >
                <p>© {{ new Date().getFullYear() }} RestoGest</p>
                <p>Logiciel en cours de développement — aucune certification fiscale à ce jour.</p>
            </div>
        </footer>
    </div>
</template>
