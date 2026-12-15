<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';

import AccessFields from '@/components/app/AccessFields.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';

const props = defineProps<{
    roles: { key: string; name: string; description: string | null; scope: string }[];
    establishments: { ulid: string; name: string; is_active: boolean }[];
    canGrantAll: boolean;
    member: {
        ulid: string;
        name: string;
        email: string;
        role: string;
        all_establishments: boolean;
        establishments: string[];
        is_active: boolean;
    };
}>();

const form = useForm({
    role: props.member.role,
    all_establishments: props.member.all_establishments,
    establishments: [...props.member.establishments],
});
</script>

<template>
    <AppLayout
        :title="`Accès de ${member.name}`"
        :breadcrumbs="[{ label: 'Collaborateurs', href: '/app/collaborateurs' }, { label: member.name }]"
    >
        <Card class="max-w-3xl">
            <CardHeader>
                <CardTitle>{{ member.name }}</CardTitle>
                <CardDescription>{{ member.email }}</CardDescription>
            </CardHeader>
            <CardContent>
                <form
                    class="flex flex-col gap-6"
                    novalidate
                    @submit.prevent="form.put(`/app/collaborateurs/${member.ulid}`)"
                >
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
                        <Button type="submit" size="lg" :disabled="form.processing" data-testid="member-save"
                            >Enregistrer</Button
                        >
                        <Button as-child variant="outline" size="lg"
                            ><Link href="/app/collaborateurs">Annuler</Link></Button
                        >
                    </div>
                </form>
            </CardContent>
        </Card>
    </AppLayout>
</template>
