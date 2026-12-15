<?php

declare(strict_types=1);

use App\Domain\Identity\Notifications\VerifyEmailNotification;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

it('modifie le profil ; un changement d’e-mail exige une nouvelle vérification', function (): void {
    Notification::fake();
    $owner = tenant()['owner'];

    $this->actingAs($owner)->put('/app/profil', [
        'first_name' => 'Issa', 'last_name' => 'Traoré', 'email' => 'Nouveau@Example.com', 'phone' => '+223 76 00 11 22',
    ])->assertSessionHasNoErrors();

    $owner->refresh();
    expect($owner->name)->toBe('Issa Traoré')
        ->and($owner->email)->toBe('nouveau@example.com')
        ->and($owner->phone)->toBe('+22376001122')
        ->and($owner->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($owner, VerifyEmailNotification::class);
});

it('refuse une adresse déjà utilisée par un autre compte', function (): void {
    $other = User::factory()->create(['email' => 'pris@example.com']);
    $owner = tenant()['owner'];

    $this->actingAs($owner)->put('/app/profil', [
        'first_name' => 'A', 'last_name' => 'B', 'email' => 'PRIS@example.com', 'phone' => '+22670000000',
    ])->assertSessionHasErrors(['email' => 'Cette adresse e-mail est déjà utilisée par un autre compte.']);
    expect($other->fresh()?->email)->toBe('pris@example.com');
});

it('change le mot de passe uniquement avec le mot de passe actuel', function (): void {
    $owner = tenant()['owner'];
    $owner->forceFill(['password' => 'ancien123'])->save();

    $this->actingAs($owner)->put('/app/profil/mot-de-passe', ['current_password' => 'faux', 'password' => 'nouveau123', 'password_confirmation' => 'nouveau123'])
        ->assertSessionHasErrors(['current_password' => 'Le mot de passe actuel est incorrect.']);

    $this->actingAs($owner)->put('/app/profil/mot-de-passe', ['current_password' => 'ancien123', 'password' => 'nouveau123', 'password_confirmation' => 'nouveau123'])
        ->assertSessionHasNoErrors();
    expect(Hash::check('nouveau123', (string) $owner->fresh()?->password))->toBeTrue();
});

it('téléverse, sert et supprime l’avatar sur un disque privé', function (): void {
    Storage::fake('local');
    $owner = tenant()['owner'];

    $this->actingAs($owner)->post('/app/profil/avatar', ['avatar' => UploadedFile::fake()->image('moi.png', 200, 200)])->assertSessionHasNoErrors();
    $path = (string) $owner->fresh()?->avatar_path;
    expect($path)->toStartWith("users/{$owner->ulid}/");
    Storage::disk('local')->assertExists($path);

    $this->actingAs($owner)->get("/medias/avatars/{$owner->ulid}")->assertOk();

    $this->actingAs($owner)->delete('/app/profil/avatar');
    Storage::disk('local')->assertMissing($path);
    expect($owner->fresh()?->avatar_path)->toBeNull();
});

it('refuse un fichier qui n’est pas une image', function (): void {
    Storage::fake('local');
    $owner = tenant()['owner'];

    $this->actingAs($owner)->post('/app/profil/avatar', ['avatar' => UploadedFile::fake()->create('script.php', 10, 'text/x-php')])
        ->assertSessionHasErrors('avatar');
});
