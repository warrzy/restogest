<?php

declare(strict_types=1);

use App\Http\Controllers\App\ContextController;
use App\Http\Controllers\App\EstablishmentController;
use App\Http\Controllers\App\MemberController;
use App\Http\Controllers\App\OrganizationController;
use App\Http\Controllers\App\ProfileController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dev\MailboxController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\OnboardingController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');
Route::get('/health', HealthController::class)->name('health');

// --- Invités -------------------------------------------------------------------
Route::middleware('guest')->group(function (): void {
    Route::get('/inscription', [RegisterController::class, 'create'])->name('register');
    Route::post('/inscription', [RegisterController::class, 'store'])->middleware('throttle:auth')->name('register.store');
    Route::get('/connexion', [LoginController::class, 'create'])->name('login');
    Route::post('/connexion', [LoginController::class, 'store'])->middleware('throttle:auth')->name('login.store');
    Route::get('/mot-de-passe/oubli', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/mot-de-passe/oubli', [PasswordResetController::class, 'email'])->middleware('throttle:auth')->name('password.email');
    Route::get('/mot-de-passe/reinitialisation/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/mot-de-passe/reinitialisation', [PasswordResetController::class, 'update'])->middleware('throttle:auth')->name('password.update');
});

// --- Invitations (lien reçu par e-mail) ------------------------------------------
Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
Route::post('/invitations/{token}/accepter', [InvitationController::class, 'accept'])->middleware('auth')->name('invitations.accept');

// --- Utilisateurs connectés ---------------------------------------------------------
Route::middleware('auth')->group(function (): void {
    Route::post('/deconnexion', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/email/verification', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verification/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification/renvoyer', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:mail')->name('verification.send');

    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding/etape/{step}', [OnboardingController::class, 'saveStep'])->whereNumber('step')->name('onboarding.step');
    Route::post('/onboarding/terminer', [OnboardingController::class, 'complete'])->name('onboarding.complete');
    Route::post('/onboarding/abandonner', [OnboardingController::class, 'cancel'])->name('onboarding.cancel');

    Route::get('/medias/avatars/{user}', [ProfileController::class, 'avatar'])->name('media.avatar');
    Route::get('/medias/organisations/{organization}/logo', [OrganizationController::class, 'logo'])->name('media.organization-logo');
});

// --- Espace de gestion (contexte tenant obligatoire) -------------------------------
Route::middleware(['auth', 'tenant'])->prefix('app')->name('app.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::post('/contexte/organisation', [ContextController::class, 'organization'])->name('context.organization');
    Route::post('/contexte/etablissement', [ContextController::class, 'establishment'])->name('context.establishment');
    Route::post('/invitations/{pendingInvitation}/accepter', [InvitationController::class, 'acceptFromApp'])->name('invitations.accept');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/mot-de-passe', [ProfileController::class, 'password'])->middleware('throttle:auth')->name('profile.password');
    Route::post('/profil/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    Route::delete('/profil/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');

    Route::get('/organisation', [OrganizationController::class, 'show'])->name('organization.show');
    Route::put('/organisation', [OrganizationController::class, 'update'])->name('organization.update');
    Route::post('/organisation/logo', [OrganizationController::class, 'updateLogo'])->name('organization.logo');
    Route::delete('/organisation/logo', [OrganizationController::class, 'destroyLogo'])->name('organization.logo.destroy');
    Route::post('/organisation/archiver', [OrganizationController::class, 'archive'])->name('organization.archive');
    Route::get('/parametres', [OrganizationController::class, 'settings'])->name('settings');
    Route::put('/parametres', [OrganizationController::class, 'updateSettings'])->name('settings.update');

    Route::get('/etablissements', [EstablishmentController::class, 'index'])->name('establishments.index');
    Route::get('/etablissements/nouveau', [EstablishmentController::class, 'create'])->name('establishments.create');
    Route::post('/etablissements', [EstablishmentController::class, 'store'])->name('establishments.store');
    Route::get('/etablissements/{establishment}', [EstablishmentController::class, 'show'])->name('establishments.show');
    Route::get('/etablissements/{establishment}/modifier', [EstablishmentController::class, 'edit'])->name('establishments.edit');
    Route::put('/etablissements/{establishment}', [EstablishmentController::class, 'update'])->name('establishments.update');
    Route::post('/etablissements/{establishment}/statut', [EstablishmentController::class, 'toggle'])->name('establishments.toggle');
    Route::put('/etablissements/{establishment}/horaires', [EstablishmentController::class, 'updateHours'])->name('establishments.hours');
    Route::post('/etablissements/{establishment}/fermetures', [EstablishmentController::class, 'storeClosure'])->name('establishments.closures.store');
    Route::delete('/etablissements/{establishment}/fermetures/{closure}', [EstablishmentController::class, 'destroyClosure'])->whereNumber('closure')->name('establishments.closures.destroy');
    Route::post('/etablissements/{establishment}/affectations', [EstablishmentController::class, 'assign'])->name('establishments.assign');
    Route::delete('/etablissements/{establishment}/affectations/{membership}', [EstablishmentController::class, 'unassign'])->name('establishments.unassign');

    Route::get('/collaborateurs', [MemberController::class, 'index'])->name('members.index');
    Route::get('/collaborateurs/inviter', [MemberController::class, 'create'])->name('members.create');
    Route::post('/collaborateurs/invitations', [MemberController::class, 'store'])->middleware('throttle:mail')->name('members.store');
    Route::get('/collaborateurs/{membership}/modifier', [MemberController::class, 'edit'])->name('members.edit');
    Route::put('/collaborateurs/{membership}', [MemberController::class, 'update'])->name('members.update');
    Route::post('/collaborateurs/{membership}/desactiver', [MemberController::class, 'deactivate'])->name('members.deactivate');
    Route::post('/collaborateurs/{membership}/reactiver', [MemberController::class, 'reactivate'])->name('members.reactivate');
    Route::post('/collaborateurs/invitations/{invitation}/renvoyer', [MemberController::class, 'resendInvitation'])->middleware('throttle:mail')->name('invitations.resend');
    Route::post('/collaborateurs/invitations/{invitation}/annuler', [MemberController::class, 'revokeInvitation'])->name('invitations.revoke');

    Route::get('/roles', [MemberController::class, 'roles'])->name('roles.index');
});

// --- Outils de développement (jamais en production) ---------------------------------
if (app()->environment(['local', 'testing'])) {
    Route::get('/_dev/mailbox', [MailboxController::class, 'index'])->name('dev.mailbox');
    Route::get('/_dev/mailbox/{id}', [MailboxController::class, 'show'])->name('dev.mailbox.show');
}
