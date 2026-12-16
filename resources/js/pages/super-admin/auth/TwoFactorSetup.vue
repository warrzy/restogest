<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import QRCode from 'qrcode';
import { onMounted, ref } from 'vue';

import TextField from '@/components/form/TextField.vue';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';

const props = defineProps<{ secret: string; uri: string }>();

const qr = ref<string | null>(null);
const form = useForm({ code: '' });

onMounted(async () => {
    qr.value = await QRCode.toDataURL(props.uri, {
        margin: 1,
        width: 220,
        color: { dark: '#141b2d', light: '#ffffff' },
    });
});
</script>

<template>
    <AuthLayout
        title="Activer la double authentification"
        description="Obligatoire pour l'administration de NABA RESTO. Elle protège toutes les organisations clientes."
    >
        <ol class="flex flex-col gap-5 text-sm">
            <li>
                <p class="font-semibold">Scannez ce code avec votre application d'authentification</p>
                <p class="text-muted-foreground">Google Authenticator, Microsoft Authenticator, 2FAS, Aegis…</p>
                <div class="mt-3 flex justify-center rounded-lg border border-border bg-white p-3">
                    <img
                        v-if="qr"
                        :src="qr"
                        alt="QR code d'activation de la double authentification"
                        width="220"
                        height="220"
                        data-testid="totp-qr"
                    />
                </div>
            </li>
            <li>
                <p class="font-semibold">Ou saisissez la clé manuellement</p>
                <p
                    class="mt-1 rounded-md bg-muted px-3 py-2 text-center font-mono text-sm tracking-wider break-all select-all"
                    data-testid="totp-secret"
                >
                    {{ secret }}
                </p>
            </li>
            <li>
                <form class="flex flex-col gap-3" @submit.prevent="form.post('/super-admin/securite/2fa')">
                    <TextField
                        id="code"
                        v-model="form.code"
                        label="Code à 6 chiffres affiché par l'application"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        required
                        :error="form.errors.code"
                    />
                    <Button type="submit" size="lg" :disabled="form.processing" data-testid="totp-confirm"
                        >Activer et continuer</Button
                    >
                </form>
            </li>
        </ol>
    </AuthLayout>
</template>
