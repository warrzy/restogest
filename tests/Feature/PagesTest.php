<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia as Assert;

it('affiche la page d’accueil publique via Inertia', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->where('app.name', 'RestoGest')
            ->where('app.locale', 'fr')
        );
});

it('affiche le tableau de bord avec l’état des services', function (): void {
    $this->get('/app')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('app/Dashboard')
            ->where('system.healthy', true)
            ->has('system.checks', 2)
            ->where('system.checks.0.key', 'database')
            ->where('system.checks.0.healthy', true)
            ->where('system.checks.1.key', 'redis')
            ->where('system.checks.1.healthy', true)
        );
});

it('renvoie une 404 en français pour une page inconnue', function (): void {
    $this->get('/page-inexistante')->assertNotFound();
});
