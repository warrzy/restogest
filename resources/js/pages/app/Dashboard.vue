<script setup lang="ts">
import { Building2, CircleCheck, CircleX, Database, Server } from '@lucide/vue';

import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';

export interface ServiceCheck {
    key: string;
    label: string;
    healthy: boolean;
}

const props = defineProps<{
    system: {
        healthy: boolean;
        checks: ServiceCheck[];
    };
}>();

const icons: Record<string, typeof Database> = {
    database: Database,
    redis: Server,
};
</script>

<template>
    <AppLayout title="Tableau de bord">
        <div class="flex flex-col gap-6">
            <section aria-labelledby="welcome-title">
                <h2 id="welcome-title" class="text-2xl font-semibold tracking-tight">Bienvenue sur RestoGest</h2>
                <p class="mt-1 text-muted-foreground">
                    Votre espace de gestion est prêt. Les modules apparaîtront ici au fil de leur livraison.
                </p>
            </section>

            <div class="grid gap-6 lg:grid-cols-3">
                <Card class="lg:col-span-2" data-testid="empty-establishments">
                    <CardHeader>
                        <CardTitle>Établissements</CardTitle>
                        <CardDescription>Les restaurants rattachés à votre organisation.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div
                            class="flex flex-col items-center justify-center gap-3 rounded-lg border border-dashed border-input px-6 py-10 text-center"
                        >
                            <span
                                class="flex size-12 items-center justify-center rounded-full bg-brand-soft text-brand"
                                aria-hidden="true"
                            >
                                <Building2 class="size-6" />
                            </span>
                            <p class="font-medium">Aucun établissement pour le moment</p>
                            <p class="max-w-md text-sm text-muted-foreground">
                                La création d’établissements sera disponible avec le module « Établissements ».
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card data-testid="system-status">
                    <CardHeader>
                        <CardTitle>État du système</CardTitle>
                        <CardDescription>Services techniques de l’application.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <ul class="flex flex-col gap-3">
                            <li
                                v-for="check in props.system.checks"
                                :key="check.key"
                                class="flex items-center gap-3"
                                :data-testid="`service-${check.key}`"
                                :data-healthy="check.healthy"
                            >
                                <component
                                    :is="icons[check.key] ?? Server"
                                    class="size-5 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                <span class="flex-1 text-sm font-medium">{{ check.label }}</span>
                                <Badge v-if="check.healthy" class="bg-success text-white">
                                    <CircleCheck aria-hidden="true" /> Opérationnel
                                </Badge>
                                <Badge v-else variant="destructive">
                                    <CircleX aria-hidden="true" /> Indisponible
                                </Badge>
                            </li>
                        </ul>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
