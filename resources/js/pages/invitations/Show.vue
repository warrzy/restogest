<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';

const props = defineProps<{
    token: string;
    invitation: {
        organization: string;
        role: string;
        inviter: string | null;
        email: string;
        status: string;
        expires_at: string;
    } | null;
    accountExists: boolean;
    emailMatches: boolean;
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user);
const form = useForm({});
const statusText: Record<string, string> = {
    accepted: 'Cette invitation a déjà été utilisée.',
    revoked: 'Cette invitation a été annulée.',
    expired: 'Cette invitation a expiré. Demandez-en une nouvelle à votre administrateur.',
};
</script>

<template>
    <AuthLayout title="Invitation">
        <div v-if="!props.invitation" data-testid="invitation-invalid">
            <p class="text-sm text-muted-foreground">Ce lien d'invitation est invalide.</p>
        </div>
        <div v-else class="flex flex-col gap-4">
            <p class="text-sm text-foreground" data-testid="invitation-summary">
                <strong>{{ props.invitation.inviter ?? 'Un administrateur' }}</strong> vous invite à rejoindre
                <strong>{{ props.invitation.organization }}</strong> en tant que
                <strong>{{ props.invitation.role }}</strong>.
            </p>
            <p
                v-if="props.invitation.status !== 'pending'"
                class="rounded-md bg-muted px-3 py-2 text-sm text-destructive"
                data-testid="invitation-status"
            >
                {{ statusText[props.invitation.status] }}
            </p>
            <template v-else-if="!user">
                <p class="text-sm text-muted-foreground">Adresse invitée : {{ props.invitation.email }}</p>
                <Button v-if="props.accountExists" as-child size="lg"
                    ><Link href="/connexion">Se connecter pour accepter</Link></Button
                >
                <Button v-else as-child size="lg" data-testid="invitation-register"
                    ><Link href="/inscription">Créer mon compte</Link></Button
                >
            </template>
            <template v-else-if="props.emailMatches">
                <Button
                    size="lg"
                    :disabled="form.processing"
                    data-testid="invitation-accept"
                    @click="form.post(`/invitations/${props.token}/accepter`)"
                >
                    Accepter l'invitation
                </Button>
                <p v-if="page.props.errors.invitation" class="text-sm text-destructive" role="alert">
                    {{ page.props.errors.invitation }}
                </p>
            </template>
            <p
                v-else
                class="rounded-md bg-muted px-3 py-2 text-sm text-destructive"
                data-testid="invitation-wrong-account"
            >
                Vous êtes connecté avec {{ user.email }}, mais cette invitation est destinée à
                {{ props.invitation.email }}.
            </p>
        </div>
    </AuthLayout>
</template>
