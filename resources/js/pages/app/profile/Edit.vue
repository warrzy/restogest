<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import UserAvatar from '@/components/app/UserAvatar.vue';
import ImageField from '@/components/form/ImageField.vue';
import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';

const props = defineProps<{
    profile: {
        first_name: string | null;
        last_name: string | null;
        email: string;
        phone: string | null;
        email_verified: boolean;
    };
}>();

const page = usePage();
const user = computed(() => page.props.auth?.user);

const infoForm = useForm({
    first_name: props.profile.first_name ?? '',
    last_name: props.profile.last_name ?? '',
    email: props.profile.email,
    phone: props.profile.phone ?? '',
});
const passwordForm = useForm({ current_password: '', password: '', password_confirmation: '' });
const avatarForm = useForm({ avatar: null as File | null });

function savePassword(): void {
    passwordForm.put('/app/profil/mot-de-passe', { preserveScroll: true, onSuccess: () => passwordForm.reset() });
}
function saveAvatar(): void {
    avatarForm.post('/app/profil/avatar', {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => avatarForm.reset(),
    });
}
</script>

<template>
    <AppLayout title="Mon profil" :breadcrumbs="[{ label: 'Mon profil' }]">
        <div class="grid gap-6 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>Informations personnelles</CardTitle>
                    <CardDescription>Une nouvelle adresse e-mail devra être confirmée.</CardDescription>
                </CardHeader>
                <CardContent>
                    <form
                        class="flex flex-col gap-4"
                        novalidate
                        @submit.prevent="infoForm.put('/app/profil', { preserveScroll: true })"
                    >
                        <div class="grid gap-4 sm:grid-cols-2">
                            <TextField
                                id="first_name"
                                v-model="infoForm.first_name"
                                label="Prénom"
                                required
                                :error="infoForm.errors.first_name"
                            />
                            <TextField
                                id="last_name"
                                v-model="infoForm.last_name"
                                label="Nom"
                                required
                                :error="infoForm.errors.last_name"
                            />
                        </div>
                        <TextField
                            id="email"
                            v-model="infoForm.email"
                            label="Adresse e-mail"
                            type="email"
                            required
                            :error="infoForm.errors.email"
                        />
                        <TextField
                            id="phone"
                            v-model="infoForm.phone"
                            label="Téléphone (format international)"
                            type="tel"
                            required
                            placeholder="+226 70 12 34 56"
                            :error="infoForm.errors.phone"
                        />
                        <Button
                            type="submit"
                            class="self-start"
                            :disabled="infoForm.processing"
                            data-testid="profile-save"
                            >Enregistrer</Button
                        >
                    </form>
                </CardContent>
            </Card>

            <div class="flex flex-col gap-6">
                <Card>
                    <CardHeader><CardTitle>Photo de profil</CardTitle></CardHeader>
                    <CardContent class="flex flex-col gap-4">
                        <UserAvatar
                            v-if="user"
                            :name="user.name"
                            :initials="user.initials"
                            :url="user.avatar_url"
                            size="lg"
                        />
                        <form class="flex flex-col gap-3" @submit.prevent="saveAvatar">
                            <ImageField
                                id="avatar"
                                v-model="avatarForm.avatar"
                                label="Nouvelle photo"
                                :error="avatarForm.errors.avatar"
                            />
                            <div class="flex gap-2">
                                <Button
                                    type="submit"
                                    :disabled="!avatarForm.avatar || avatarForm.processing"
                                    data-testid="avatar-save"
                                    >Téléverser</Button
                                >
                                <ConfirmDialog
                                    v-if="user?.avatar_url"
                                    title="Supprimer la photo ?"
                                    description="Vos initiales seront affichées à la place."
                                    confirm-label="Supprimer"
                                    destructive
                                    @confirm="router.delete('/app/profil/avatar', { preserveScroll: true })"
                                >
                                    <Button type="button" variant="outline">Supprimer</Button>
                                </ConfirmDialog>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Mot de passe</CardTitle>
                        <CardDescription>Vos autres sessions ouvertes seront déconnectées.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form class="flex flex-col gap-4" novalidate @submit.prevent="savePassword">
                            <TextField
                                id="current_password"
                                v-model="passwordForm.current_password"
                                label="Mot de passe actuel"
                                type="password"
                                autocomplete="current-password"
                                required
                                :error="passwordForm.errors.current_password"
                            />
                            <TextField
                                id="new_password"
                                v-model="passwordForm.password"
                                label="Nouveau mot de passe"
                                type="password"
                                autocomplete="new-password"
                                required
                                :error="passwordForm.errors.password"
                            />
                            <TextField
                                id="new_password_confirmation"
                                v-model="passwordForm.password_confirmation"
                                label="Confirmation"
                                type="password"
                                autocomplete="new-password"
                                required
                            />
                            <Button
                                type="submit"
                                class="self-start"
                                :disabled="passwordForm.processing"
                                data-testid="password-save"
                                >Modifier le mot de passe</Button
                            >
                        </form>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
