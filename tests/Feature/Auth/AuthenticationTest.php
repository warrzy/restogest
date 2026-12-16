<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Notifications\VerifyEmailNotification;
use App\Models\User;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('affiche les pages de connexion et d’inscription', function (): void {
    $this->get('/connexion')->assertOk()->assertInertia(fn (Assert $p) => $p->component('auth/Login'));
    $this->get('/inscription')->assertOk()->assertInertia(fn (Assert $p) => $p->component('auth/Register')->has('countries'));
});

it('inscrit un utilisateur, normalise ses données et envoie la confirmation d’e-mail', function (): void {
    Notification::fake();

    $this->post('/inscription', [
        'first_name' => 'Awa',
        'last_name' => 'Ouédraogo',
        'email' => '  Awa@Example.COM ',
        'phone' => '+226 70 12 34 56',
        'password' => 'motdepasse1',
        'password_confirmation' => 'motdepasse1',
    ])->assertRedirect(route('onboarding.show'));

    $user = User::query()->where('email', 'awa@example.com')->firstOrFail();
    expect($user->name)->toBe('Awa Ouédraogo')
        ->and($user->phone)->toBe('+22670123456')
        ->and($user->hasVerifiedEmail())->toBeFalse();
    $this->assertAuthenticatedAs($user);
    Notification::assertSentTo($user, VerifyEmailNotification::class);
    expect(AuditLog::query()->where('action', 'auth.registered')->where('user_id', $user->id)->exists())->toBeTrue();
});

it('refuse une inscription invalide avec des messages en français', function (): void {
    User::factory()->create(['email' => 'pris@example.com']);

    $this->from('/inscription')->post('/inscription', [
        'first_name' => '',
        'last_name' => 'X',
        'email' => 'PRIS@example.com',
        'phone' => '70123456',
        'password' => 'court',
        'password_confirmation' => 'autre',
    ])->assertRedirect('/inscription')
        ->assertSessionHasErrors([
            'first_name' => 'Le champ prénom est obligatoire.',
            'email' => 'Un compte existe déjà avec cette adresse e-mail.',
        ])
        ->assertSessionHasErrors(['phone', 'password']);

    $this->assertGuest();
});

it('connecte, maintient la session (se souvenir de moi) et déconnecte', function (): void {
    $user = User::factory()->create(['password' => 'motdepasse1']);

    $response = $this->post('/connexion', ['email' => strtoupper($user->email), 'password' => 'motdepasse1', 'remember' => true]);
    // Sans organisation, l'unique destination possible est la création d'organisation.
    $response->assertRedirect(route('onboarding.show'));
    $this->assertAuthenticatedAs($user);
    expect(collect($response->headers->getCookies())->contains(
        fn ($cookie): bool => str_starts_with($cookie->getName(), 'remember_web_'),
    ))->toBeTrue();
    expect($user->fresh()?->last_login_at)->not->toBeNull();

    $this->post('/deconnexion')->assertRedirect(route('login'));
    $this->assertGuest();
});

it('refuse un mot de passe incorrect sans révéler l’existence du compte', function (): void {
    $user = User::factory()->create(['password' => 'motdepasse1']);

    $this->post('/connexion', ['email' => $user->email, 'password' => 'faux'])
        ->assertSessionHasErrors(['email' => 'Adresse e-mail ou mot de passe incorrect.']);
    $this->post('/connexion', ['email' => 'inconnu@example.com', 'password' => 'faux'])
        ->assertSessionHasErrors(['email' => 'Adresse e-mail ou mot de passe incorrect.']);
    $this->assertGuest();
});

it('bloque après 5 tentatives excessives', function (): void {
    $user = User::factory()->create(['password' => 'motdepasse1']);
    RateLimiter::clear(strtolower($user->email).'|127.0.0.1');

    foreach (range(1, 5) as $_) {
        $this->post('/connexion', ['email' => $user->email, 'password' => 'faux']);
    }

    $this->post('/connexion', ['email' => $user->email, 'password' => 'motdepasse1'])
        ->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('Trop de tentatives');
    $this->assertGuest();
});

it('refuse la connexion d’un compte désactivé et coupe une session déjà ouverte', function (): void {
    $user = User::factory()->deactivated()->create(['password' => 'motdepasse1']);
    $this->post('/connexion', ['email' => $user->email, 'password' => 'motdepasse1'])
        ->assertSessionHasErrors(['email' => 'Ce compte est désactivé. Contactez votre administrateur.']);
    $this->assertGuest();

    $active = tenant()['owner'];
    $this->actingAs($active)->get('/app')->assertOk();
    $active->forceFill(['deactivated_at' => now()])->save();
    $this->get('/app')->assertRedirect(route('login'));
    $this->assertGuest();
});

it('redirige un invité vers la connexion', function (): void {
    $this->get('/app')->assertRedirect(route('login'));
    $this->get('/app/etablissements')->assertRedirect(route('login'));
});

it('renvoie vers la connexion avec un message clair quand la session a expiré', function (): void {
    $exception = new HttpException(419, 'Page Expired');
    $request = Request::create('/app/profil', 'PUT');
    $request->setLaravelSession(app('session.store'));

    $rendered = app(ExceptionHandler::class)->render($request, $exception);

    expect($rendered->getStatusCode())->toBe(302)
        ->and($rendered->headers->get('Location'))->toBe(route('login'))
        ->and(app('session.store')->get('error'))->toBe('Votre session a expiré. Veuillez vous reconnecter.');
});

it('dirige un membre d\'organisation vers l\'espace de gestion après connexion', function (): void {
    $t = tenant();
    $t['owner']->forceFill(['password' => 'motdepasse1'])->save();

    $this->post('/connexion', ['email' => $t['owner']->email, 'password' => 'motdepasse1'])
        ->assertRedirect(route('app.dashboard'));
});
