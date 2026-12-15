<script setup lang="ts">
import {
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogOverlay,
    AlertDialogPortal,
    AlertDialogRoot,
    AlertDialogTitle,
    AlertDialogTrigger,
} from 'reka-ui';

import { buttonVariants } from '@/components/ui/button';
import { cn } from '@/lib/utils';

/** Fenêtre de confirmation pour les actions sensibles. */
withDefaults(
    defineProps<{
        title: string;
        description: string;
        confirmLabel?: string;
        destructive?: boolean;
        processing?: boolean;
    }>(),
    { confirmLabel: 'Confirmer', destructive: false, processing: false },
);

const emit = defineEmits<{ confirm: [] }>();
</script>

<template>
    <AlertDialogRoot>
        <AlertDialogTrigger as-child>
            <slot />
        </AlertDialogTrigger>
        <AlertDialogPortal>
            <AlertDialogOverlay class="fixed inset-0 z-50 bg-black/40" />
            <AlertDialogContent
                class="fixed top-1/2 left-1/2 z-50 w-[calc(100vw-2rem)] max-w-md -translate-x-1/2 -translate-y-1/2 rounded-xl border border-border bg-card p-6 shadow-lg"
                data-testid="confirm-dialog"
            >
                <AlertDialogTitle class="text-lg font-semibold text-foreground">{{ title }}</AlertDialogTitle>
                <AlertDialogDescription class="mt-2 text-sm text-muted-foreground">{{
                    description
                }}</AlertDialogDescription>
                <slot name="body" />
                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <AlertDialogCancel :class="cn(buttonVariants({ variant: 'outline' }))">Annuler</AlertDialogCancel>
                    <AlertDialogAction
                        :class="cn(buttonVariants({ variant: destructive ? 'destructive' : 'default' }))"
                        :disabled="processing"
                        data-testid="confirm-action"
                        @click="emit('confirm')"
                    >
                        {{ confirmLabel }}
                    </AlertDialogAction>
                </div>
            </AlertDialogContent>
        </AlertDialogPortal>
    </AlertDialogRoot>
</template>
