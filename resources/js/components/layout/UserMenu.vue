<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { LogOut, ShieldCheck, UserRound } from '@lucide/vue';
import {
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuPortal,
    DropdownMenuRoot,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from 'reka-ui';
import { computed } from 'vue';

import UserAvatar from '@/components/app/UserAvatar.vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);
</script>

<template>
    <DropdownMenuRoot v-if="user">
        <DropdownMenuTrigger
            class="flex size-11 items-center justify-center rounded-full hover:ring-2 hover:ring-border"
            data-testid="user-menu"
            :aria-label="`Menu de ${user.name}`"
        >
            <UserAvatar :name="user.name" :initials="user.initials" :url="user.avatar_url" size="sm" />
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent
                align="end"
                :side-offset="6"
                class="z-50 w-60 rounded-lg border border-border bg-popover p-1 shadow-md"
            >
                <DropdownMenuLabel class="px-2 py-2">
                    <span class="block truncate text-sm font-semibold">{{ user.name }}</span>
                    <span class="block truncate text-xs text-muted-foreground">{{ user.email }}</span>
                </DropdownMenuLabel>
                <DropdownMenuSeparator class="my-1 h-px bg-border" />
                <DropdownMenuItem
                    class="flex min-h-10 cursor-pointer items-center gap-2 rounded-md px-2 text-sm outline-none data-highlighted:bg-muted"
                    data-testid="menu-profile"
                    @select="router.visit('/app/profil')"
                >
                    <UserRound class="size-4" aria-hidden="true" /> Mon profil
                </DropdownMenuItem>
                <DropdownMenuItem
                    v-if="user.is_platform_admin"
                    class="flex min-h-10 cursor-pointer items-center gap-2 rounded-md px-2 text-sm outline-none data-highlighted:bg-muted"
                    data-testid="menu-platform"
                    @select="router.visit('/super-admin')"
                >
                    <ShieldCheck class="size-4" aria-hidden="true" /> Administration NABA RESTO
                </DropdownMenuItem>
                <DropdownMenuItem
                    class="flex min-h-10 cursor-pointer items-center gap-2 rounded-md px-2 text-sm text-destructive outline-none data-highlighted:bg-muted"
                    data-testid="menu-logout"
                    @select="router.post('/deconnexion')"
                >
                    <LogOut class="size-4" aria-hidden="true" /> Se déconnecter
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
