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

it('affiche le tableau de bord avec l’état des services pour un membre', function (): void {
    $t = tenant();

    $this->actingAs($t['owner'])->get('/app')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/Dashboard')
            ->where('system.healthy', true)
            ->has('system.checks', 2)
            ->where('system.checks.0.key', 'database')
            ->where('system.checks.1.key', 'redis')
            ->where('counts.establishments', 2)
        );
});

it('renvoie une 404 pour une page inconnue', function (): void {
    $this->get('/page-inexistante')->assertNotFound();
});

it('n’expose la boîte aux lettres de développement que hors production', function (): void {
    $this->get('/_dev/mailbox')->assertOk()->assertJsonStructure(['messages']);
});
