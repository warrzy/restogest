<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';

import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/AuthLayout.vue';

const props = defineProps<{ codes: string[] }>();
const copied = ref(false);

async function copy() {
    await navigator.clipboard?.writeText(props.codes.join('\n'));
    copied.value = true;
}
</script>

<template>
    <AuthLayout
        title="Codes de secours"
        description="Conservez-les hors de votre téléphone. Chacun ne fonctionne qu'une fois. Ils ne seront plus affichés."
    >
        <ul class="grid grid-cols-2 gap-2 font-mono text-sm" data-testid="recovery-codes">
            <li v-for="code in codes" :key="code" class="rounded-md bg-muted px-3 py-2 text-center tracking-wider">
                {{ code }}
            </li>
        </ul>
        <div class="mt-5 flex flex-col gap-2 sm:flex-row">
            <Button type="button" variant="outline" class="flex-1" @click="copy">{{
                copied ? 'Codes copiés' : 'Copier les codes'
            }}</Button>
            <Button as-child class="flex-1"><Link href="/super-admin">J'ai conservé mes codes</Link></Button>
        </div>
    </AuthLayout>
</template>
