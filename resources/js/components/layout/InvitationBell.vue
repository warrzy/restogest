<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Bell } from '@lucide/vue';
import {
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuPortal,
    DropdownMenuRoot,
    DropdownMenuTrigger,
} from 'reka-ui';
import { computed } from 'vue';

/** Notifications : invitations en attente pour l'adresse de l'utilisateur. */
const page = usePage();
const invitations = computed(() => page.props.invitations ?? []);

function accept(ulid: string): void {
    router.post(`/app/invitations/${ulid}/accepter`);
}
</script>

<template>
    <DropdownMenuRoot>
        <DropdownMenuTrigger
            class="relative flex size-11 items-center justify-center rounded-md hover:bg-muted"
            data-testid="notifications"
            :aria-label="invitations.length ? `${invitations.length} invitation(s) en attente` : 'Notifications'"
        >
            <Bell class="size-5" aria-hidden="true" />
            <span
                v-if="invitations.length"
                class="absolute top-1.5 right-1.5 flex size-4 items-center justify-center rounded-full bg-brand-accent text-[0.65rem] font-bold text-white"
                data-testid="notifications-count"
            >
                {{ invitations.length }}
            </span>
        </DropdownMenuTrigger>
        <DropdownMenuPortal>
            <DropdownMenuContent
                align="end"
                :side-offset="6"
                class="z-50 w-80 rounded-lg border border-border bg-popover p-1 shadow-md"
            >
                <DropdownMenuLabel class="px-2 py-1.5 text-xs font-semibold text-muted-foreground"
                    >Notifications</DropdownMenuLabel
                >
                <p v-if="!invitations.length" class="px-2 py-3 text-sm text-muted-foreground">Aucune notification.</p>
                <DropdownMenuItem
                    v-for="invitation in invitations"
                    :key="invitation.ulid"
                    class="flex cursor-pointer flex-col items-start gap-0.5 rounded-md px-2 py-2 text-sm outline-none data-highlighted:bg-muted"
                    :data-testid="`accept-invitation-${invitation.ulid}`"
                    @select="accept(invitation.ulid)"
                >
                    <span class="font-medium">Invitation : {{ invitation.organization }}</span>
                    <span class="text-xs text-muted-foreground"
                        >Rôle : {{ invitation.role }} — cliquer pour accepter</span
                    >
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
