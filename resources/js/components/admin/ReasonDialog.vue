<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import {
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogOverlay,
    DialogPortal,
    DialogRoot,
    DialogTitle,
    DialogTrigger,
} from 'reka-ui';
import { ref } from 'vue';

import { Button } from '@/components/ui/button';

/** Action sensible exigeant un motif (journalisé). */
const props = withDefaults(
    defineProps<{
        title: string;
        description: string;
        action: string;
        method?: 'post' | 'delete';
        confirmLabel: string;
        destructive?: boolean;
        withReason?: boolean;
        testid?: string;
    }>(),
    { method: 'post', destructive: true, withReason: true, testid: undefined },
);

const open = ref(false);
const form = useForm({ reason: '' });

function submit() {
    form.submit(props.method, props.action, {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
    });
}
</script>

<template>
    <DialogRoot v-model:open="open">
        <DialogTrigger as-child><slot /></DialogTrigger>
        <DialogPortal>
            <DialogOverlay class="fixed inset-0 z-50 bg-admin/60" />
            <DialogContent
                class="fixed top-1/2 left-1/2 z-50 w-[calc(100vw-2rem)] max-w-md -translate-x-1/2 -translate-y-1/2 rounded-xl border border-border bg-card p-6 shadow-xl"
                :data-testid="testid"
            >
                <DialogTitle class="font-display text-xl font-bold text-admin">{{ title }}</DialogTitle>
                <DialogDescription class="mt-2 text-sm text-muted-foreground">{{ description }}</DialogDescription>
                <form class="mt-5 flex flex-col gap-4" @submit.prevent="submit">
                    <div v-if="withReason">
                        <label :for="`${testid ?? 'reason'}-input`" class="text-sm font-medium"
                            >Motif (journalisé)</label
                        >
                        <textarea
                            :id="`${testid ?? 'reason'}-input`"
                            v-model="form.reason"
                            name="reason"
                            rows="3"
                            required
                            minlength="5"
                            class="mt-1.5 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <p v-if="form.errors.reason" class="mt-1 text-sm text-destructive">{{ form.errors.reason }}</p>
                    </div>
                    <slot name="fields" :form="form" />
                    <div class="flex justify-end gap-2">
                        <DialogClose as-child><Button type="button" variant="outline">Annuler</Button></DialogClose>
                        <Button
                            type="submit"
                            :variant="destructive ? 'destructive' : 'default'"
                            :disabled="form.processing"
                            >{{ confirmLabel }}</Button
                        >
                    </div>
                </form>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
