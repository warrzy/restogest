<?php

declare(strict_types=1);

use App\Domain\Platform\Mail\PlatformMailConfigurator;
use App\Domain\Platform\Models\MailLog;
use App\Domain\Platform\Settings\PlatformSettings;
use App\Http\Controllers\SuperAdmin\MailController;
use Illuminate\Support\Facades\DB;

$smtp = fn (array $o = []): array => [
    'host' => 'smtp.hostinger.com', 'port' => 465, 'encryption' => 'ssl', 'username' => 'contact@restogestpro.com',
    'password' => 'MotDePasseSecret!42', 'from_address' => 'contact@restogestpro.com', 'from_name' => 'NABA RESTO',
    'reply_to' => 'support@restogestpro.com', 'sandbox' => true, ...$o,
];

it('chiffre le mot de passe SMTP et ne le renvoie jamais à l\'interface', function () use ($smtp): void {
    asPlatformAdmin()->put('/super-admin/emails/smtp', $smtp())->assertSessionHasNoErrors();

    expect(DB::table('platform_settings')->where('group', 'smtp')->value('secrets'))->not->toContain('MotDePasseSecret');
    expect(app(PlatformSettings::class)->secret('smtp', 'password'))->toBe('MotDePasseSecret!42');

    $page = asPlatformAdmin()->get('/super-admin/emails')->assertOk()->viewData('page');
    expect(json_encode($page))->not->toContain('MotDePasseSecret')
        ->and($page['props']['smtp']['password_set'])->toBeTrue()
        ->and($page['props']['smtp']['host'])->toBe('smtp.hostinger.com')
        ->and($page['props']['smtp']['port'])->toBe(465);

    // Un champ vide conserve le mot de passe existant.
    asPlatformAdmin()->put('/super-admin/emails/smtp', $smtp(['password' => '']))->assertSessionHasNoErrors();
    expect(app(PlatformSettings::class)->secret('smtp', 'password'))->toBe('MotDePasseSecret!42');
});

it('capture les envois en sandbox et refuse le test de connexion réelle', function () use ($smtp): void {
    asPlatformAdmin()->put('/super-admin/emails/smtp', $smtp())->assertSessionHasNoErrors();

    asPlatformAdmin()->post('/super-admin/emails/test-connexion')->assertSessionHas('error', fn ($m) => str_contains($m, 'sandbox'));
    asPlatformAdmin()->post('/super-admin/emails/test-envoi', ['to' => 'test@exemple.test'])->assertSessionHas('success', fn ($m) => str_contains($m, 'simulé'));

    $log = MailLog::query()->latest('id')->firstOrFail();
    expect($log->sandbox)->toBeTrue()->and($log->status)->toBe('sent')->and($log->template)->toBe('test')->and($log->to)->toBe('test@exemple.test');
    expect(config('mail.default'))->toBe('platform')->and(config('mail.mailers.platform.transport'))->toBe('devbox');
});

it('configure le transport Hostinger en TLS implicite hors sandbox', function () use ($smtp): void {
    asPlatformAdmin()->put('/super-admin/emails/smtp', $smtp(['sandbox' => false]))->assertSessionHasNoErrors();
    app(PlatformMailConfigurator::class)->apply();
    expect(config('mail.mailers.platform'))->toMatchArray(['transport' => 'smtp', 'scheme' => 'smtps', 'host' => 'smtp.hostinger.com', 'port' => 465])
        ->and(config('mail.from.address'))->toBe('contact@restogestpro.com');
});

it('prévisualise chacun des modèles HTML', function (): void {
    foreach (array_keys(MailController::TEMPLATES) as $template) {
        asPlatformAdmin()->get("/super-admin/emails/modeles/{$template}")->assertOk()->assertSee('NABA', false);
    }
});

it('active et désactive le mode maintenance en gardant l\'accès administrateur', function (): void {
    $admin = platformAdmin();
    asPlatformAdmin($admin)->put('/super-admin/parametres/maintenance', ['enabled' => true, 'message' => 'Mise à jour en cours.'])->assertSessionHasNoErrors();

    auth()->logout();
    $this->get('/')->assertStatus(503)->assertSee('Mise à jour en cours.');
    $this->get('/connexion')->assertOk();
    $this->get('/health')->assertOk();
    $t = tenant();
    $this->actingAs($t['owner'])->get('/app')->assertStatus(503);
    asPlatformAdmin($admin)->get('/super-admin')->assertOk();

    asPlatformAdmin($admin)->put('/super-admin/parametres/maintenance', ['enabled' => false, 'message' => 'Mise à jour en cours.'])->assertSessionHasNoErrors();
    $this->get('/')->assertOk();
});

it('ferme les inscriptions libres depuis les paramètres', function (): void {
    asPlatformAdmin()->put('/super-admin/parametres/registration', ['open' => false, 'default_plan_code' => 'essentiel', 'trial_days' => 7])->assertSessionHasNoErrors();
    auth()->logout();
    $this->get('/inscription')->assertRedirect('/connexion');
});
