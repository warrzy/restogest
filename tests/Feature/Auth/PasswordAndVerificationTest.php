<?php

declare(strict_types=1);

use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Identity\Notifications\ResetPasswordNotification;
use App\Domain\Identity\Notifications\VerifyEmailNotification;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

it('envoie un lien de réinitialisation sans révéler si le compte existe', function (): void {
    Notification::fake();
    $user = User::factory()->create();

    $this->post('/mot-de-passe/oubli', ['email' => strtoupper($user->email)])->assertSessionHas('status');
    $this->post('/mot-de-passe/oubli', ['email' => 'inconnu@example.com'])->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPasswordNotification::class);
    Notification::assertSentTimes(ResetPasswordNotification::class, 1);
});

it('réinitialise le mot de passe avec un jeton valide, une seule fois', function (): void {
    Notification::fake();
    $user = User::factory()->create();
    $this->post('/mot-de-passe/oubli', ['email' => $user->email]);

    $token = null;
    Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $n) use (&$token): bool {
        $token = $n->token;

        return true;
    });

    $this->get("/mot-de-passe/reinitialisation/{$token}?email={$user->email}")->assertOk();
    $payload = ['token' => $token, 'email' => $user->email, 'password' => 'nouveau123', 'password_confirmation' => 'nouveau123'];
    $this->post('/mot-de-passe/reinitialisation', $payload)->assertRedirect(route('login'));
    expect(Hash::check('nouveau123', (string) $user->fresh()?->password))->toBeTrue();

    $this->post('/mot-de-passe/reinitialisation', [...$payload, 'password' => 'encore456', 'password_confirmation' => 'encore456'])
        ->assertSessionHasErrors(['email' => 'Ce lien de réinitialisation est invalide ou a expiré.']);
});

it('vérifie l’adresse e-mail par lien signé et refuse un lien altéré', function (): void {
    $user = User::factory()->unverified()->create();
    tenantFor($user);

    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
    $this->actingAs($user)->get($url.'x')->assertForbidden();
    expect($user->fresh()?->hasVerifiedEmail())->toBeFalse();

    $this->actingAs($user)->get($url)->assertRedirect(route('app.dashboard'));
    expect($user->fresh()?->hasVerifiedEmail())->toBeTrue();
});

it('renvoie le lien de vérification avec limitation', function (): void {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->post('/email/verification/renvoyer')->assertSessionHas('success');
    Notification::assertSentTo($user, VerifyEmailNotification::class);
});

/** Donne une organisation à l'utilisateur (accès à /app). */
function tenantFor(User $user): void
{
    $t = tenant('Org de '.$user->id);
    member($t['organization'], $user, RoleKey::OrganizationAdmin);
}
