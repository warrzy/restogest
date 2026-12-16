<?php

declare(strict_types=1);

use App\Domain\Identity\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Notification;

it('suspend un compte, ferme ses sessions et le réactive', function (): void {
    $t = tenant();
    $owner = $t['owner'];

    asPlatformAdmin()->post("/super-admin/utilisateurs/{$owner->ulid}/suspendre", ['reason' => 'Fraude suspectée'])->assertSessionHasNoErrors();
    expect($owner->fresh()?->deactivated_at)->not->toBeNull();
    $this->actingAs($owner->fresh())->get('/app')->assertRedirect('/connexion');
    $this->assertGuest();

    asPlatformAdmin()->post("/super-admin/utilisateurs/{$owner->ulid}/reactiver")->assertSessionHasNoErrors();
    expect($owner->fresh()?->deactivated_at)->toBeNull();
});

it('révoque les sessions ouvertes avant la révocation', function (): void {
    $t = tenant();
    $owner = $t['owner'];
    $this->actingAs($owner)->withSession(['auth.logged_in_at' => now()->subMinute()->getTimestamp()])->get('/app')->assertOk();

    asPlatformAdmin()->post("/super-admin/utilisateurs/{$owner->ulid}/sessions")->assertSessionHasNoErrors();

    $this->actingAs($owner->fresh())->withSession(['auth.logged_in_at' => now()->subMinute()->getTimestamp()])
        ->get('/app')->assertRedirect('/connexion');
});

it('protège le dernier administrateur de plateforme actif', function (): void {
    $admin = platformAdmin();
    asPlatformAdmin($admin)->post("/super-admin/utilisateurs/{$admin->ulid}/administrateur")->assertSessionHasErrors('user');
    expect($admin->fresh()?->is_platform_admin)->toBeTrue();

    $other = platformAdmin();
    asPlatformAdmin($admin)->post("/super-admin/utilisateurs/{$other->ulid}/suspendre", ['reason' => 'Départ de l\'équipe'])->assertSessionHasNoErrors();
    asPlatformAdmin($admin)->post("/super-admin/utilisateurs/{$admin->ulid}/administrateur")->assertSessionHasErrors('user');
});

it('déclenche une réinitialisation sans jamais exposer de mot de passe', function (): void {
    Notification::fake();
    $t = tenant();

    $response = asPlatformAdmin()->get("/super-admin/utilisateurs/{$t['owner']->ulid}")->assertOk();
    expect(json_encode($response->viewData('page')))->not->toContain('password')->not->toContain('two_factor_secret');

    asPlatformAdmin()->post("/super-admin/utilisateurs/{$t['owner']->ulid}/reinitialisation")->assertSessionHasNoErrors();
    Notification::assertSentTo($t['owner'], ResetPasswordNotification::class);
});
