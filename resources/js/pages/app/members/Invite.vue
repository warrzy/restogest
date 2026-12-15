<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';

import AccessFields from '@/components/app/AccessFields.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';

const props = defineProps<{
    roles: { key: string; name: string; description: string | null; scope: string }[];
    establishments: { ulid: string; name: string; is_active: boolean }[];
    canGrantAll: boolean;
}>();

const form = useForm({
    email: '',
    role: props.roles.at(-1)?.key ?? '',
    all_establishments: false,
    establishments: [] as string[],
});
</script>

<template>
    <AppLayout
        title="Inviter un collaborateur"
        :breadcrumbs="[{ label: 'Collaborateurs', href: '/app/collaborateurs' }, { label: 'Invitation' }]"
    >
        <Card class="max-w-3xl">
            <CardHeader>
                <CardTitle>Nouvelle invitation</CardTitle>
                <CardDescription
                    >Un lien personnel, valable 7 jours et utilisable une seule fois, sera envoyé par
                    e-mail.</CardDescription
                >
            </CardHeader>
            <CardContent>
                <form
                    class="flex flex-col gap-6"
                    novalidate
                    @submit.prevent="form.post('/app/collaborateurs/invitations')"
                >
                    <TextField
                        id="email"
                        v-model="form.email"
                        label="Adresse e-mail"
                        type="email"
                        required
                        :error="form.errors.email"
                    />
                    <AccessFields
                        v-model:role="form.role"
                        v-model:all-establishments="form.all_establishments"
                        v-model:selected="form.establishments"
                        :roles="roles"
                        :establishment-options="establishments"
                        :can-grant-all="canGrantAll"
                        :errors="form.errors"
                    />
                    <div class="flex gap-2">
                        <Button type="submit" size="lg" :disabled="form.processing" data-testid="invite-submit">{{
                            form.processing ? 'Envoi…' : "Envoyer l'invitation"
                        }}</Button>
                        <Button as-child variant="outline" size="lg"
                            ><Link href="/app/collaborateurs">Annuler</Link></Button
                        >
                    </div>
                </form>
            </CardContent>
        </Card>
    </AppLayout>
</template>
