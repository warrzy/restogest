<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Models\Membership;
use App\Models\User;
use App\Support\Database\Ids;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Acceptation à usage unique (verrou de ligne) par le titulaire de l'adresse.
 */
final readonly class AcceptInvitation
{
    public function __construct(private RecordAudit $audit) {}

    public function handle(User $user, Invitation $invitation): Membership
    {
        return DB::transaction(function () use ($user, $invitation): Membership {
            /** @var Invitation $locked */
            $locked = Invitation::query()->with('role')->whereKey($invitation->id)->lockForUpdate()->firstOrFail();

            if (Str::lower($locked->email) !== Str::lower($user->email)) {
                throw ValidationException::withMessages(['invitation' => "Cette invitation est destinée à une autre adresse e-mail ({$locked->email})."]);
            }
            if (! $locked->isPending()) {
                throw ValidationException::withMessages(['invitation' => match ($locked->status()) {
                    'accepted' => 'Cette invitation a déjà été utilisée.',
                    'revoked' => 'Cette invitation a été annulée.',
                    default => 'Cette invitation a expiré. Demandez-en une nouvelle.',
                }]);
            }

            $membership = Membership::query()->where('organization_id', $locked->organization_id)->where('user_id', $user->id)->first();
            if ($membership === null) {
                $membership = new Membership([
                    'organization_id' => $locked->organization_id,
                    'user_id' => $user->id,
                    'role_id' => $locked->role_id,
                    'all_establishments' => $locked->all_establishments,
                    'invited_by' => $locked->invited_by,
                ]);
                $membership->save();
            } else {
                // Réintégration d'un ancien collaborateur avec les droits de l'invitation.
                $membership->forceFill([
                    'role_id' => $locked->role_id,
                    'all_establishments' => $locked->all_establishments,
                    'deactivated_at' => null,
                ])->save();
            }
            $membership->syncEstablishments(
                $locked->all_establishments ? [] : Ids::list($locked->establishments()->pluck('establishments.id')),
            );

            $locked->forceFill(['accepted_at' => now(), 'accepted_by' => $user->id])->save();
            if (! $user->hasVerifiedEmail()) {
                // Le lien reçu par e-mail prouve la possession de l'adresse.
                $user->markEmailAsVerified();
            }
            $user->forceFill(['current_organization_id' => $locked->organization_id, 'current_establishment_id' => null])->save();

            $this->audit->handle('invitation.accepted', $user, $locked->organization_id, $locked, ['role' => $locked->role->key]);

            return $membership;
        });
    }
}
