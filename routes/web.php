<?php

declare(strict_types=1);

use App\Http\Controllers\App\CatalogController;
use App\Http\Controllers\App\CatalogSettingsController;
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
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SpaceController;
use App\Http\Controllers\SuperAdmin as SA;
use Illuminate\Support\Facades\Route;

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/pages/{slug}', [SiteController::class, 'page'])->where('slug', '[a-z0-9-]+')->name('site.page');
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

    Route::get('/espaces', [SpaceController::class, 'index'])->name('spaces.index');
    Route::get('/organisation-suspendue', [SpaceController::class, 'suspended'])->name('account.suspended');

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

    Route::get('/catalogue', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/catalogue/produits/nouveau', [CatalogController::class, 'create'])->name('catalog.products.create');
    Route::post('/catalogue/produits', [CatalogController::class, 'store'])->name('catalog.products.store');
    Route::get('/catalogue/produits/{product}', [CatalogController::class, 'edit'])->name('catalog.products.edit');
    Route::put('/catalogue/produits/{product}', [CatalogController::class, 'update'])->name('catalog.products.update');
    Route::delete('/catalogue/produits/{product}', [CatalogController::class, 'destroy'])->name('catalog.products.destroy');
    Route::get('/catalogue/export', [CatalogController::class, 'export'])->name('catalog.export');
    Route::post('/catalogue/import', [CatalogController::class, 'import'])->name('catalog.import');
    Route::get('/catalogue/reglages', [CatalogSettingsController::class, 'index'])->name('catalog.settings');
    Route::post('/catalogue/categories', [CatalogSettingsController::class, 'storeCategory'])->name('catalog.categories.store');
    Route::put('/catalogue/categories/{category}', [CatalogSettingsController::class, 'updateCategory'])->name('catalog.categories.update');
    Route::delete('/catalogue/categories/{category}', [CatalogSettingsController::class, 'destroyCategory'])->name('catalog.categories.destroy');
    Route::post('/catalogue/taxes', [CatalogSettingsController::class, 'storeTax'])->name('catalog.taxes.store');
    Route::put('/catalogue/taxes/{taxRate}', [CatalogSettingsController::class, 'updateTax'])->name('catalog.taxes.update');
    Route::delete('/catalogue/taxes/{taxRate}', [CatalogSettingsController::class, 'destroyTax'])->name('catalog.taxes.destroy');
    Route::post('/catalogue/supplements', [CatalogSettingsController::class, 'storeGroup'])->name('catalog.groups.store');
    Route::put('/catalogue/supplements/{optionGroup}', [CatalogSettingsController::class, 'updateGroup'])->name('catalog.groups.update');
    Route::delete('/catalogue/supplements/{optionGroup}', [CatalogSettingsController::class, 'destroyGroup'])->name('catalog.groups.destroy');
});

// --- Super administration de la plateforme -----------------------------------------
Route::middleware(['auth', 'platform:setup'])->prefix('super-admin')->name('super-admin.')->group(function (): void {
    Route::get('/securite/2fa', [SA\TwoFactorController::class, 'setup'])->name('2fa.setup');
    Route::post('/securite/2fa', [SA\TwoFactorController::class, 'confirm'])->middleware('throttle:two-factor')->name('2fa.confirm');
    Route::get('/2fa', [SA\TwoFactorController::class, 'challenge'])->name('2fa.challenge');
    Route::post('/2fa', [SA\TwoFactorController::class, 'verify'])->middleware('throttle:two-factor')->name('2fa.verify');
});

Route::middleware(['auth', 'platform'])->prefix('super-admin')->name('super-admin.')->group(function (): void {
    Route::get('/', SA\DashboardController::class)->name('dashboard');
    Route::get('/recherche', [SA\DashboardController::class, 'search'])->name('search');
    Route::get('/securite/codes-de-secours', [SA\TwoFactorController::class, 'recovery'])->name('2fa.recovery');
    Route::post('/securite/codes-de-secours', [SA\TwoFactorController::class, 'regenerate'])->name('2fa.regenerate');

    Route::get('/entreprises', [SA\OrganizationController::class, 'index'])->name('organizations.index');
    Route::get('/entreprises/export', [SA\OrganizationController::class, 'export'])->name('organizations.export');
    Route::get('/entreprises/{organization}', [SA\OrganizationController::class, 'show'])->name('organizations.show');
    Route::post('/entreprises/{organization}/suspendre', [SA\OrganizationController::class, 'suspend'])->name('organizations.suspend');
    Route::post('/entreprises/{organization}/reactiver', [SA\OrganizationController::class, 'reactivate'])->name('organizations.reactivate');
    Route::post('/entreprises/{organization}/acces-support', [SA\OrganizationController::class, 'grantSupport'])->name('organizations.support.grant');
    Route::delete('/entreprises/{organization}/acces-support', [SA\OrganizationController::class, 'revokeSupport'])->name('organizations.support.revoke');
    Route::post('/entreprises/{organization}/abonnement', [SA\SubscriptionController::class, 'assign'])->name('organizations.subscription.assign');
    Route::post('/entreprises/{organization}/integrations/{connector}', [SA\IntegrationController::class, 'configure'])->where('connector', '[a-z_]+')->name('organizations.integrations.configure');

    Route::get('/utilisateurs', [SA\UserController::class, 'index'])->name('users.index');
    Route::get('/utilisateurs/{user}', [SA\UserController::class, 'show'])->name('users.show');
    Route::post('/utilisateurs/{user}/suspendre', [SA\UserController::class, 'suspend'])->name('users.suspend');
    Route::post('/utilisateurs/{user}/reactiver', [SA\UserController::class, 'reactivate'])->name('users.reactivate');
    Route::post('/utilisateurs/{user}/sessions', [SA\UserController::class, 'revokeSessions'])->name('users.sessions.revoke');
    Route::post('/utilisateurs/{user}/reinitialisation', [SA\UserController::class, 'sendPasswordReset'])->middleware('throttle:mail')->name('users.password-reset');
    Route::post('/utilisateurs/{user}/administrateur', [SA\UserController::class, 'togglePlatformAdmin'])->name('users.platform-admin');

    Route::get('/offres', [SA\PlanController::class, 'index'])->name('plans.index');
    Route::get('/offres/nouvelle', [SA\PlanController::class, 'create'])->name('plans.create');
    Route::post('/offres', [SA\PlanController::class, 'store'])->name('plans.store');
    Route::get('/offres/{plan}', [SA\PlanController::class, 'edit'])->name('plans.edit');
    Route::put('/offres/{plan}', [SA\PlanController::class, 'update'])->name('plans.update');

    Route::get('/abonnements', [SA\SubscriptionController::class, 'index'])->name('subscriptions.index');
    Route::post('/abonnements/{subscription}/offre', [SA\SubscriptionController::class, 'changePlan'])->name('subscriptions.change-plan');
    Route::post('/abonnements/{subscription}/{action}', [SA\SubscriptionController::class, 'action'])
        ->whereIn('action', ['renouveler', 'suspendre', 'reactiver', 'resilier', 'appliquer-version'])->name('subscriptions.action');

    Route::get('/site/apercu', [SA\SiteController::class, 'preview'])->name('site.preview');
    Route::post('/site/publier', [SA\SiteController::class, 'publish'])->name('site.publish');
    Route::delete('/site/brouillon', [SA\SiteController::class, 'discard'])->name('site.discard');
    Route::post('/site/versions/{revision}/restaurer', [SA\SiteController::class, 'restore'])->whereNumber('revision')->name('site.restore');
    Route::post('/site/medias', [SA\SiteController::class, 'upload'])->name('site.media.store');
    Route::delete('/site/medias/{media}', [SA\SiteController::class, 'destroyMedia'])->name('site.media.destroy');
    Route::put('/site/sections/{section}', [SA\SiteController::class, 'update'])->where('section', '[a-z]+')->name('site.update');
    Route::get('/site/{page?}', [SA\SiteController::class, 'edit'])->where('page', '[a-z]+')->name('site.edit');

    Route::get('/emails', [SA\MailController::class, 'index'])->name('mail.index');
    Route::put('/emails/smtp', [SA\MailController::class, 'update'])->name('mail.update');
    Route::post('/emails/test-connexion', [SA\MailController::class, 'testConnection'])->middleware('throttle:mail')->name('mail.test-connection');
    Route::post('/emails/test-envoi', [SA\MailController::class, 'testSend'])->middleware('throttle:mail')->name('mail.test-send');
    Route::post('/emails/echecs/{uuid}/relancer', [SA\MailController::class, 'retry'])->whereUuid('uuid')->name('mail.retry');
    Route::get('/emails/modeles/{template}', [SA\MailController::class, 'preview'])->where('template', '[a-z_]+')->name('mail.preview');

    Route::get('/integrations', [SA\IntegrationController::class, 'index'])->name('integrations.index');
    Route::delete('/integrations/{integration}', [SA\IntegrationController::class, 'revoke'])->name('integrations.revoke');

    Route::get('/parametres/{group}', [SA\SettingsController::class, 'edit'])->where('group', '[a-z]+')->name('settings.edit');
    Route::put('/parametres/{group}', [SA\SettingsController::class, 'update'])->where('group', '[a-z]+')->name('settings.update');
});

// --- Outils de développement (jamais en production) ---------------------------------
if (app()->environment(['local', 'testing'])) {
    Route::get('/_dev/mailbox', [MailboxController::class, 'index'])->name('dev.mailbox');
    Route::get('/_dev/mailbox/{id}', [MailboxController::class, 'show'])->name('dev.mailbox.show');
}
