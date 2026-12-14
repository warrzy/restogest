<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ExternalLink, Menu } from '@lucide/vue';
import { computed, ref } from 'vue';

import AppLogo from '@/components/AppLogo.vue';
import SidebarNav from '@/components/layout/SidebarNav.vue';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { navigation } from '@/config/navigation';

const props = defineProps<{ title: string }>();

const page = usePage();
const currentUrl = computed(() => page.url);
const mobileNavOpen = ref(false);
</script>

<template>
    <Head :title="props.title" />

    <div class="min-h-dvh bg-background">
        <a
            href="#contenu"
            class="sr-only z-50 rounded-md bg-card px-4 py-2 focus:not-sr-only focus:fixed focus:top-2 focus:left-2"
        >
            Aller au contenu
        </a>

        <!-- Navigation latérale (ordinateur) -->
        <aside
            class="fixed inset-y-0 left-0 z-30 hidden w-sidebar flex-col border-r border-sidebar-border bg-sidebar lg:flex"
            data-testid="sidebar"
        >
            <div class="flex h-topbar shrink-0 items-center border-b border-sidebar-border px-5">
                <Link href="/" aria-label="RestoGest — accueil">
                    <AppLogo />
                </Link>
            </div>
            <div class="flex-1 overflow-y-auto px-3 py-5">
                <SidebarNav :sections="navigation" :current-url="currentUrl" />
            </div>
        </aside>

        <!-- Navigation latérale (tablette et mobile) -->
        <Sheet v-model:open="mobileNavOpen">
            <SheetContent side="left" class="w-[85vw] max-w-sidebar gap-0 overflow-y-auto bg-sidebar p-0">
                <SheetHeader class="h-topbar justify-center border-b border-sidebar-border px-5">
                    <SheetTitle><AppLogo /></SheetTitle>
                    <SheetDescription class="sr-only">Menu de navigation de RestoGest</SheetDescription>
                </SheetHeader>
                <div class="px-3 py-5">
                    <SidebarNav :sections="navigation" :current-url="currentUrl" @navigate="mobileNavOpen = false" />
                </div>
            </SheetContent>
        </Sheet>

        <div class="flex min-h-dvh flex-col lg:pl-sidebar">
            <!-- Barre supérieure -->
            <header
                class="sticky top-0 z-20 flex h-topbar shrink-0 items-center gap-3 border-b border-border bg-card/95 px-4 backdrop-blur sm:px-6"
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
                <h1 class="truncate text-lg font-semibold text-foreground" data-testid="page-title">
                    {{ props.title }}
                </h1>
                <div class="ml-auto flex items-center gap-2">
                    <Button variant="outline" size="sm" as-child>
                        <Link href="/">
                            <ExternalLink aria-hidden="true" />
                            <span class="hidden sm:inline">Site public</span>
                            <span class="sr-only sm:hidden">Site public</span>
                        </Link>
                    </Button>
                </div>
            </header>

            <main id="contenu" class="mx-auto w-full max-w-7xl flex-1 p-4 sm:p-6 lg:p-8">
                <slot />
            </main>
        </div>
    </div>
</template>
