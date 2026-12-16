<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

it('affiche la page d’accueil publique via Inertia', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('app.name', 'NABA RESTO')
            ->where('app.locale', 'fr')
            ->where('auth', null)
            ->where('tenant', null)
        );
});

it('affiche le tableau de bord restaurateur avec l’offre et les quotas, sans informations techniques', function (): void {
    $t = tenant();

    $this->actingAs($t['owner'])->get('/app')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/Dashboard')
            ->missing('system')
            ->has('plan.quotas', 4)
            ->where('plan.quotas.0.key', 'establishments')
            ->where('plan.quotas.0.usage', 2)
            ->where('counts.establishments', 2)
        );
});

it('renvoie une 404 pour une page inconnue', function (): void {
    $this->get('/page-inexistante')->assertNotFound();
});

it('n’expose la boîte aux lettres de développement que hors production', function (): void {
    $this->get('/_dev/mailbox')->assertOk()->assertJsonStructure(['messages']);
});
