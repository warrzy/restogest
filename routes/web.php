<?php

declare(strict_types=1);

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

// Espace de gestion. L'authentification et le contexte tenant seront ajoutés
// avec les modules Identity et Tenancy (docs/ROADMAP.md, phase 1).
Route::prefix('app')->name('app.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
});

Route::get('/health', HealthController::class)->name('health');
