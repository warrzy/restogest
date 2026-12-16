<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Billing\QuotaGuard;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Models\Membership;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Notifications\InvitationNotification;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class InviteCollaborator
{
    public function __construct(private RecordAudit $audit) {}

    /**
     * @param  list<int>  $establishmentIds
     */
    public function handle(User $inviter, int $organizationId, string $email, Role $role, bool $allEstablishments, array $establishmentIds): Invitation
    {
        $email = Str::lower(trim($email));

        $alreadyMember = Membership::query()
            ->where('organization_id', $organizationId)
            ->active()
            ->whereHas('user', fn ($q) => $q->whereRaw('lower(email) = ?', [$email]))
            ->exists();
        if ($alreadyMember) {
            throw ValidationException::withMessages(['email' => 'Cette personne fait déjà partie de votre organisation.']);
        }
        $pending = Invitation::query()->where('organization_id', $organizationId)
            ->whereRaw('lower(email) = ?', [$email])->whereNull('accepted_at')->whereNull('revoked_at')->first();
        if ($pending !== null && $pending->isPending()) {
            throw ValidationException::withMessages(['email' => 'Une invitation est déjà en attente pour cette adresse. Vous pouvez la renvoyer.']);
        }

        $organization = Organization::query()->findOrFail($organizationId);
        app(QuotaGuard::class)->ensureCanAdd($organization, 'users', 1, 'email');

        $token = Str::random(48);
        $invitation = DB::transaction(function () use ($pending, $inviter, $organizationId, $email, $role, $allEstablishments, $establishmentIds, $token): Invitation {
            // Une invitation expirée non acceptée est remplacée.
            $pending?->forceFill(['revoked_at' => now()])->save();

            $invitation = new Invitation([
                'organization_id' => $organizationId,
                'email' => $email,
                'role_id' => $role->id,
                'all_establishments' => $role->isOrganizationWide() || $allEstablishments,
                'token_hash' => Invitation::hashToken($token),
                'expires_at' => now()->addDays(Invitation::VALIDITY_DAYS),
                'invited_by' => $inviter->id,
                'last_sent_at' => now(),
                'send_count' => 1,
            ]);
            $invitation->save();

            if (! $invitation->all_establishments) {
                $invitation->establishments()->sync(
                    collect($establishmentIds)->mapWithKeys(fn (int $id): array => [$id => ['organization_id' => $organizationId]])->all(),
                );
            }

            $this->audit->handle('invitation.sent', $inviter, $organizationId, $invitation, ['email' => $email, 'role' => $role->key]);

            return $invitation;
        });

        Notification::route('mail', $email)->notify(new InvitationNotification($invitation, $token));

        return $invitation;
    }

    /** Nouveau jeton (l'ancien lien devient invalide) et nouvelle échéance. */
    public function resend(User $actor, Invitation $invitation): void
    {
        if (! $invitation->isPending() && $invitation->status() !== 'expired') {
            throw ValidationException::withMessages(['invitation' => 'Cette invitation ne peut plus être renvoyée.']);
        }
        if ($invitation->last_sent_at !== null && $invitation->last_sent_at->gt(now()->subMinute())) {
            throw ValidationException::withMessages(['invitation' => 'Patientez une minute avant de renvoyer cette invitation.']);
        }

        $token = Str::random(48);
        $invitation->forceFill([
            'token_hash' => Invitation::hashToken($token),
            'expires_at' => now()->addDays(Invitation::VALIDITY_DAYS),
            'last_sent_at' => now(),
            'send_count' => $invitation->send_count + 1,
        ])->save();
        $this->audit->handle('invitation.resent', $actor, $invitation->organization_id, $invitation);

        Notification::route('mail', $invitation->email)->notify(new InvitationNotification($invitation, $token));
    }
}
