<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    Building2,
    CreditCard,
    Globe,
    LayoutDashboard,
    LogOut,
    Mail,
    Menu,
    Plug,
    Repeat,
    Settings,
    ShieldCheck,
    Store,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';

import AdminSearch from '@/components/admin/AdminSearch.vue';
import NotificationCenter from '@/components/admin/NotificationCenter.vue';
import FlashMessages from '@/components/app/FlashMessages.vue';
import AppLogo from '@/components/AppLogo.vue';
import { Sheet, SheetContent, SheetDescription, SheetTitle } from '@/components/ui/sheet';

const props = defineProps<{ title: string; subtitle?: string }>();

const page = usePage();
const mobileOpen = ref(false);
const user = computed(() => page.props.auth?.user);
const platform = computed(() => page.props.platform);

const groups = [
    {
        label: 'Pilotage',
        items: [{ label: 'Tableau de bord', href: '/super-admin', icon: LayoutDashboard, exact: true }],
    },
    {
        label: 'Clients',
        items: [
            { label: 'Entreprises', href: '/super-admin/entreprises', icon: Building2 },
            { label: 'Utilisateurs', href: '/super-admin/utilisateurs', icon: Users },
        ],
    },
    {
        label: 'Commercial',
        items: [
            { label: 'Offres', href: '/super-admin/offres', icon: CreditCard },
            { label: 'Abonnements', href: '/super-admin/abonnements', icon: Repeat },
            { label: 'Site internet', href: '/super-admin/site', icon: Globe },
        ],
    },
    {
        label: 'Plateforme',
        items: [
            { label: 'E-mails et SMTP', href: '/super-admin/emails', icon: Mail },
            { label: 'Intégrations', href: '/super-admin/integrations', icon: Plug },
            {
                label: 'Paramètres',
                href: '/super-admin/parametres/identity',
                icon: Settings,
                match: '/super-admin/parametres',
            },
        ],
    },
];

const path = computed(() => page.url.split('?')[0] ?? '');
function isActive(item: { href: string; exact?: boolean; match?: string }): boolean {
    if (item.exact) {
        return path.value === item.href;
    }
    return path.value.startsWith(item.match ?? item.href);
}
</script>

<template>
    <Head :title="`${props.title} · Administration`" />
    <FlashMessages />
    <a
        href="#contenu"
        class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded focus:bg-card focus:px-3 focus:py-2"
    >
        Aller au contenu
    </a>

    <div class="min-h-dvh bg-background">
        <!-- Navigation latérale (ordinateur) -->
        <aside
            class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col bg-admin text-admin-foreground lg:flex"
            data-testid="admin-sidebar"
        >
            <div class="flex h-16 items-center gap-2 px-5">
                <AppLogo tone="dark" />
            </div>
            <div
                class="mx-5 mb-3 flex items-center gap-2 rounded-md border border-admin-line px-2.5 py-1.5 text-xs text-admin-muted"
            >
                <ShieldCheck class="size-3.5 text-brand-gold" aria-hidden="true" />Administration de la plateforme
            </div>
            <nav aria-label="Administration" class="flex-1 overflow-y-auto px-3 pb-4">
                <div v-for="group in groups" :key="group.label" class="mt-4 first:mt-1">
                    <p class="px-3 pb-1.5 text-xs font-semibold text-admin-muted">{{ group.label }}</p>
                    <Link
                        v-for="item in group.items"
                        :key="item.href"
                        :href="item.href"
                        class="relative flex min-h-10 items-center gap-3 rounded-md px-3 text-sm font-medium transition-colors"
                        :class="
                            isActive(item) ? 'bg-admin-active text-white' : 'text-admin-foreground hover:bg-admin-panel'
                        "
                        :aria-current="isActive(item) ? 'page' : undefined"
                    >
                        <span
                            v-if="isActive(item)"
                            class="absolute inset-y-2 left-0 w-0.5 rounded-full bg-brand-gold"
                            aria-hidden="true"
                        />
                        <component :is="item.icon" class="size-4.5 shrink-0" aria-hidden="true" />
                        {{ item.label }}
                    </Link>
                </div>
            </nav>
            <div class="border-t border-admin-line p-3">
                <Link
                    v-if="platform?.has_app"
                    href="/app"
                    class="flex min-h-10 items-center gap-3 rounded-md px-3 text-sm text-admin-foreground hover:bg-admin-panel"
                >
                    <Store class="size-4.5" aria-hidden="true" />Espace restaurateur
                </Link>
                <button
                    type="button"
                    class="flex min-h-10 w-full items-center gap-3 rounded-md px-3 text-sm text-admin-foreground hover:bg-admin-panel"
                    data-testid="admin-logout"
                    @click="router.post('/deconnexion')"
                >
                    <LogOut class="size-4.5" aria-hidden="true" />Se déconnecter
                </button>
            </div>
            <span class="h-1 weave" aria-hidden="true" />
        </aside>

        <!-- Navigation mobile -->
        <Sheet v-model:open="mobileOpen">
            <SheetContent
                side="left"
                class="w-[85vw] max-w-72 gap-0 overflow-y-auto border-0 bg-admin p-0 text-admin-foreground"
            >
                <SheetTitle class="flex h-16 items-center px-5"><AppLogo tone="dark" /></SheetTitle>
                <SheetDescription class="sr-only">Navigation de l'administration</SheetDescription>
                <nav aria-label="Administration (mobile)" class="px-3 pb-6">
                    <div v-for="group in groups" :key="group.label" class="mt-4">
                        <p class="px-3 pb-1.5 text-xs font-semibold text-admin-muted">{{ group.label }}</p>
                        <Link
                            v-for="item in group.items"
                            :key="item.href"
                            :href="item.href"
                            class="flex min-h-11 items-center gap-3 rounded-md px-3 text-sm font-medium"
                            :class="isActive(item) ? 'bg-admin-active text-white' : 'hover:bg-admin-panel'"
                            @click="mobileOpen = false"
                        >
                            <component :is="item.icon" class="size-4.5" aria-hidden="true" />{{ item.label }}
                        </Link>
                    </div>
                    <button
                        type="button"
                        class="mt-6 flex min-h-11 w-full items-center gap-3 rounded-md px-3 text-sm hover:bg-admin-panel"
                        @click="router.post('/deconnexion')"
                    >
                        <LogOut class="size-4.5" aria-hidden="true" />Se déconnecter
                    </button>
                </nav>
            </SheetContent>
        </Sheet>

        <div class="flex min-h-dvh min-w-0 flex-col lg:pl-64">
            <header
                class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-border bg-card/95 px-4 backdrop-blur sm:px-6"
            >
                <button
                    type="button"
                    class="flex size-10 items-center justify-center rounded-lg hover:bg-muted lg:hidden"
                    aria-label="Ouvrir la navigation"
                    data-testid="admin-mobile-menu"
                    @click="mobileOpen = true"
                >
                    <Menu class="size-5" aria-hidden="true" />
                </button>
                <div class="min-w-0 flex-1"><AdminSearch /></div>
                <div class="ml-auto flex items-center gap-1">
                    <NotificationCenter :items="platform?.notifications ?? []" />
                    <span
                        class="ml-1 hidden size-9 items-center justify-center rounded-full bg-admin text-xs font-bold text-white sm:flex"
                        :title="user?.name"
                        >{{ user?.initials }}</span
                    >
                </div>
            </header>

            <main id="contenu" class="mx-auto w-full max-w-[1400px] flex-1 px-4 py-5 sm:px-6 lg:py-6">
                <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
                    <div class="min-w-0">
                        <slot name="breadcrumb" />
                        <h1
                            class="font-display text-2xl font-bold tracking-tight text-admin sm:text-3xl"
                            data-testid="page-title"
                        >
                            {{ props.title }}
                        </h1>
                        <p v-if="props.subtitle" class="mt-1 text-sm text-muted-foreground">{{ props.subtitle }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2"><slot name="actions" /></div>
                </div>
                <slot />
            </main>
        </div>
    </div>
</template>
