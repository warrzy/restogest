<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { MailWarning, Menu, PanelLeftClose, PanelLeftOpen } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';

import Breadcrumbs from '@/components/app/Breadcrumbs.vue';
import FlashMessages from '@/components/app/FlashMessages.vue';
import AppLogo from '@/components/AppLogo.vue';
import EstablishmentSwitcher from '@/components/layout/EstablishmentSwitcher.vue';
import InvitationBell from '@/components/layout/InvitationBell.vue';
import OrganizationSwitcher from '@/components/layout/OrganizationSwitcher.vue';
import SidebarNav from '@/components/layout/SidebarNav.vue';
import UserMenu from '@/components/layout/UserMenu.vue';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { navigation, visibleNavigation } from '@/config/navigation';
import type { Breadcrumb } from '@/types/global';

const props = withDefaults(defineProps<{ title: string; breadcrumbs?: Breadcrumb[] }>(), { breadcrumbs: () => [] });

const page = usePage();
const currentUrl = computed(() => page.url);
const sections = computed(() => visibleNavigation(navigation, page.props.tenant?.permissions ?? []));
const user = computed(() => page.props.auth?.user);
const mobileNavOpen = ref(false);
const collapsed = ref(false);
const navigating = ref(false);

const STORAGE_KEY = 'restogest.sidebar.collapsed';

onMounted(() => {
    try {
        collapsed.value = window.localStorage.getItem(STORAGE_KEY) === '1';
    } catch {
        collapsed.value = false;
    }
    router.on('start', () => (navigating.value = true));
    router.on('finish', () => (navigating.value = false));
});

function toggleSidebar(): void {
    collapsed.value = !collapsed.value;
    try {
        window.localStorage.setItem(STORAGE_KEY, collapsed.value ? '1' : '0');
    } catch {
        // Stockage indisponible : préférence non mémorisée.
    }
}

const crumbs = computed<Breadcrumb[]>(() => [{ label: 'Accueil', href: '/app' }, ...props.breadcrumbs]);
</script>

<template>
    <Head :title="props.title" />
    <FlashMessages />

    <div class="min-h-dvh bg-background">
        <a
            href="#contenu"
            class="sr-only z-50 rounded-md bg-card px-4 py-2 focus:not-sr-only focus:fixed focus:top-2 focus:left-2"
        >
            Aller au contenu
        </a>

        <!-- Navigation latérale rétractable (ordinateur) -->
        <aside
            class="fixed inset-y-0 left-0 z-30 hidden flex-col bg-sidebar transition-[width] lg:flex"
            :class="collapsed ? 'w-18' : 'w-sidebar'"
            data-testid="sidebar"
            :data-collapsed="collapsed"
        >
            <div
                class="flex h-topbar shrink-0 items-center border-b border-sidebar-border"
                :class="collapsed ? 'justify-center' : 'px-5'"
            >
                <Link href="/app" aria-label="NABA RESTO — tableau de bord">
                    <AppLogo :show-name="!collapsed" tone="dark" />
                </Link>
            </div>
            <div class="border-b border-sidebar-border p-2">
                <OrganizationSwitcher :collapsed="collapsed" />
            </div>
            <div class="flex-1 overflow-y-auto px-3 py-4">
                <SidebarNav :sections="sections" :current-url="currentUrl" :collapsed="collapsed" />
            </div>
            <div class="border-t border-sidebar-border p-2">
                <Button
                    variant="ghost"
                    class="w-full text-sidebar-foreground hover:bg-sidebar-hover hover:text-white"
                    :class="collapsed ? 'justify-center px-0' : 'justify-start'"
                    data-testid="toggle-sidebar"
                    :aria-label="collapsed ? 'Déplier la navigation' : 'Replier la navigation'"
                    @click="toggleSidebar"
                >
                    <PanelLeftOpen v-if="collapsed" class="size-5" />
                    <template v-else><PanelLeftClose class="size-5" /> Replier</template>
                </Button>
            </div>
        </aside>

        <!-- Navigation latérale (tablette et mobile) -->
        <Sheet v-model:open="mobileNavOpen">
            <SheetContent
                side="left"
                class="w-[85vw] max-w-sidebar gap-0 overflow-y-auto border-0 bg-sidebar p-0 text-sidebar-foreground"
            >
                <SheetHeader class="h-topbar justify-center border-b border-sidebar-border px-5">
                    <SheetTitle><AppLogo tone="dark" /></SheetTitle>
                    <SheetDescription class="sr-only">Menu de navigation de NABA RESTO</SheetDescription>
                </SheetHeader>
                <div class="border-b border-sidebar-border p-2">
                    <OrganizationSwitcher />
                </div>
                <div class="px-3 py-4">
                    <SidebarNav :sections="sections" :current-url="currentUrl" @navigate="mobileNavOpen = false" />
                </div>
            </SheetContent>
        </Sheet>

        <div class="flex min-h-dvh flex-col transition-[padding]" :class="collapsed ? 'lg:pl-18' : 'lg:pl-sidebar'">
            <!-- Barre supérieure -->
            <header
                class="sticky top-0 z-20 flex h-topbar shrink-0 items-center gap-2 border-b border-border bg-card/95 px-3 backdrop-blur sm:gap-3 sm:px-6"
                data-testid="topbar"
            >
                <Button
                    variant="ghost"
                    size="icon"
                    class="lg:hidden"
                    aria-label="Ouvrir le menu"
                    data-testid="open-menu"
                    @click="mobileNavOpen = true"
                >
                    <Menu class="size-6" />
                </Button>
                <div class="min-w-0 flex-1">
                    <Breadcrumbs :items="crumbs" />
                    <h1
                        class="truncate text-base font-semibold text-foreground md:hidden"
                        data-testid="page-title-mobile"
                    >
                        {{ props.title }}
                    </h1>
                </div>
                <EstablishmentSwitcher />
                <InvitationBell />
                <UserMenu />
            </header>

            <div
                v-if="navigating"
                class="h-0.5 w-full animate-pulse bg-brand-accent"
                role="progressbar"
                aria-label="Chargement"
            />

            <div
                v-if="user && !user.email_verified"
                class="flex flex-wrap items-center gap-2 border-b border-warning/30 bg-brand-accent-soft px-4 py-2 text-sm text-foreground sm:px-6"
                data-testid="verify-banner"
            >
                <MailWarning class="size-4 text-brand-accent" aria-hidden="true" />
                <span>Confirmez votre adresse e-mail pour inviter des collaborateurs.</span>
                <Link
                    href="/email/verification/renvoyer"
                    method="post"
                    as="button"
                    class="font-medium text-brand-accent underline"
                >
                    Renvoyer le lien
                </Link>
            </div>

            <main id="contenu" class="mx-auto w-full max-w-7xl flex-1 p-4 sm:p-6 lg:p-8">
                <h1
                    class="sr-only md:not-sr-only md:mb-6 md:block md:font-display md:text-3xl md:font-bold md:tracking-tight md:text-brand-night"
                    data-testid="page-title"
                >
                    {{ props.title }}
                </h1>
                <slot />
            </main>
        </div>
    </div>
</template>
