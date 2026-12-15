<?php

declare(strict_types=1);

use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Models\Membership;
use App\Domain\Identity\Notifications\InvitationNotification;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Invite et renvoie le jeton en clair capturé dans la notification. */
function inviteAndCapture(TestCase $test, User $inviter, array $payload): string
{
    Notification::fake();
    $test->actingAs($inviter)->post('/app/collaborateurs/invitations', $payload)->assertSessionHasNoErrors();
    $token = '';
    Notification::assertSentOnDemand(InvitationNotification::class, function (InvitationNotification $n) use (&$token): bool {
        $token = $n->token;

        return true;
    });

    return $token;
}

beforeEach(function (): void {
    $this->t = tenant('Groupe Saveurs', ['Saveurs Ouaga 2000', 'Saveurs Koulouba']);
});

it('invite un nouveau collaborateur qui crée son compte et rejoint l’organisation', function (): void {
    [$ouaga] = $this->t['establishments'];
    $token = inviteAndCapture($this, $this->t['owner'], ['email' => 'Caissier@Example.com', 'role' => 'cashier', 'establishments' => [$ouaga->ulid]]);

    $invitation = Invitation::query()->sole();
    expect($invitation->email)->toBe('caissier@example.com')
        ->and($invitation->token_hash)->toBe(hash('sha256', $token))
        ->and($invitation->token_hash)->not->toBe($token)
        ->and($invitation->expires_at->isAfter(now()->addDays(6)))->toBeTrue();

    $this->post('/deconnexion');
    $this->get("/invitations/{$token}")->assertInertia(fn (Assert $p) => $p
        ->where('invitation.organization', 'Groupe Saveurs')->where('accountExists', false));
    $this->post('/inscription', [
        'first_name' => 'Moussa', 'last_name' => 'Kaboré', 'email' => 'caissier@example.com', 'phone' => '+22670000001',
        'password' => 'motdepasse1', 'password_confirmation' => 'motdepasse1',
    ])->assertRedirect("/invitations/{$token}");

    $user = User::query()->where('email', 'caissier@example.com')->sole();
    expect($user->hasVerifiedEmail())->toBeTrue(); // adresse prouvée par l'invitation

    $this->post("/invitations/{$token}/accepter")->assertRedirect(route('app.dashboard'));
    $membership = Membership::query()->where('user_id', $user->id)->sole();
    expect($membership->role->key)->toBe('cashier')
        ->and($membership->establishments->pluck('id')->all())->toBe([$ouaga->id])
        ->and($invitation->fresh()?->accepted_at)->not->toBeNull();

    $this->get('/app')->assertInertia(fn (Assert $p) => $p->where('tenant.organization.name', 'Groupe Saveurs')->has('tenant.establishments', 1));
});

it('est à usage unique', function (): void {
    $token = inviteAndCapture($this, $this->t['owner'], ['email' => 'a@example.com', 'role' => 'org_admin']);
    $user = User::factory()->create(['email' => 'a@example.com']);

    $this->actingAs($user)->post("/invitations/{$token}/accepter")->assertRedirect(route('app.dashboard'));
    $this->actingAs($user)->post("/invitations/{$token}/accepter")
        ->assertSessionHasErrors(['invitation' => 'Cette invitation a déjà été utilisée.']);
    expect(Membership::query()->where('user_id', $user->id)->count())->toBe(1);
});

it('refuse une invitation expirée, révoquée ou destinée à une autre adresse', function (): void {
    $token = inviteAndCapture($this, $this->t['owner'], ['email' => 'b@example.com', 'role' => 'org_admin']);
    $invitation = Invitation::query()->sole();
    $intrus = User::factory()->create(['email' => 'intrus@example.com']);

    $this->actingAs($intrus)->post("/invitations/{$token}/accepter")->assertSessionHasErrors('invitation');

    $invited = User::factory()->create(['email' => 'b@example.com']);
    $invitation->forceFill(['expires_at' => now()->subMinute()])->save();
    $this->actingAs($invited)->post("/invitations/{$token}/accepter")
        ->assertSessionHasErrors(['invitation' => 'Cette invitation a expiré. Demandez-en une nouvelle.']);

    $invitation->forceFill(['expires_at' => now()->addDay()])->save();
    $this->actingAs($this->t['owner'])->post("/app/collaborateurs/invitations/{$invitation->ulid}/annuler")->assertSessionHasNoErrors();
    $this->actingAs($invited)->post("/invitations/{$token}/accepter")
        ->assertSessionHasErrors(['invitation' => 'Cette invitation a été annulée.']);
    expect(Membership::query()->where('user_id', $invited->id)->exists())->toBeFalse();
});

it('renvoyer une invitation invalide l’ancien lien', function (): void {
    $old = inviteAndCapture($this, $this->t['owner'], ['email' => 'c@example.com', 'role' => 'org_admin']);
    $invitation = Invitation::query()->sole();
    $invitation->forceFill(['last_sent_at' => now()->subMinutes(5)])->save();

    $new = inviteAndCaptureResend($this, $invitation);
    expect($new)->not->toBe($old)->and($invitation->fresh()?->send_count)->toBe(2);

    $this->get("/invitations/{$old}")->assertInertia(fn (Assert $p) => $p->where('invitation', null));
    $this->get("/invitations/{$new}")->assertInertia(fn (Assert $p) => $p->where('invitation.status', 'pending'));

    // Anti-rafale : un second renvoi immédiat est refusé.
    $this->actingAs($this->t['owner'])->post("/app/collaborateurs/invitations/{$invitation->ulid}/renvoyer")
        ->assertSessionHasErrors('invitation');
});

it('gère un utilisateur disposant déjà d’un compte (acceptation depuis l’application)', function (): void {
    $other = tenant('Le Baobab', ['Le Baobab Centre']);
    $existing = $other['owner']; // e-mail vérifié par la factory
    inviteAndCapture($this, $this->t['owner'], ['email' => $existing->email, 'role' => 'accountant']);
    $invitation = Invitation::query()->sole();

    $this->actingAs($existing)->get('/app')->assertInertia(fn (Assert $p) => $p
        ->has('invitations', 1)->where('invitations.0.organization', 'Groupe Saveurs'));
    $this->post("/app/invitations/{$invitation->ulid}/accepter")->assertRedirect(route('app.dashboard'));

    $this->get('/app')->assertInertia(fn (Assert $p) => $p
        ->where('tenant.organization.name', 'Groupe Saveurs')
        ->where('tenant.role.key', 'accountant')
        ->has('tenant.organizations', 2)
        ->has('invitations', 0));
});

it('empêche une invitation en double et l’invitation d’un membre existant', function (): void {
    inviteAndCapture($this, $this->t['owner'], ['email' => 'd@example.com', 'role' => 'org_admin']);
    $this->actingAs($this->t['owner'])->post('/app/collaborateurs/invitations', ['email' => 'D@example.com', 'role' => 'org_admin'])
        ->assertSessionHasErrors(['email' => 'Une invitation est déjà en attente pour cette adresse. Vous pouvez la renvoyer.']);
    $this->post('/app/collaborateurs/invitations', ['email' => $this->t['owner']->email, 'role' => 'org_admin'])
        ->assertSessionHasErrors(['email' => 'Cette personne fait déjà partie de votre organisation.']);
});

it('exige une adresse vérifiée pour inviter', function (): void {
    $this->t['owner']->forceFill(['email_verified_at' => null])->save();
    $this->actingAs($this->t['owner'])->post('/app/collaborateurs/invitations', ['email' => 'e@example.com', 'role' => 'org_admin'])
        ->assertSessionHasErrors('email');
    expect(Invitation::query()->count())->toBe(0);
});

function inviteAndCaptureResend(TestCase $test, Invitation $invitation): string
{
    Notification::fake();
    $owner = Membership::query()->where('organization_id', $invitation->organization_id)->whereHas('role', fn ($q) => $q->where('key', RoleKey::Owner->value))->sole()->user;
    $test->actingAs($owner)->post("/app/collaborateurs/invitations/{$invitation->ulid}/renvoyer")->assertSessionHasNoErrors();
    $token = '';
    Notification::assertSentOnDemand(InvitationNotification::class, function (InvitationNotification $n) use (&$token): bool {
        $token = $n->token;

        return true;
    });

    return $token;
}
