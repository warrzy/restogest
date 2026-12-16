<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Billing\Actions\StartDefaultSubscription;
use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Identity\Models\Membership;
use App\Domain\Identity\Models\Role;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Crée de manière transactionnelle l'organisation, son premier établissement
 * et l'appartenance « propriétaire » du créateur.
 */
final readonly class CreateOrganization
{
    public function __construct(private RecordAudit $audit, private StartDefaultSubscription $startSubscription) {}

    /**
     * @param  array<string, mixed>  $organization
     * @param  array<string, mixed>  $establishment
     * @param  array<string, mixed>  $configuration
     * @return array{0: Organization, 1: Establishment}
     */
    public function handle(User $owner, array $organization, array $establishment, array $configuration, ?string $draftLogoPath = null): array
    {
        return DB::transaction(function () use ($owner, $organization, $establishment, $configuration, $draftLogoPath): array {
            $org = new Organization([
                'name' => $organization['name'],
                'legal_name' => $organization['legal_name'] ?? null,
                'country_code' => $organization['country_code'],
                'city' => $organization['city'],
                'address' => $organization['address'],
                'phone' => $organization['phone'],
                'email' => $organization['email'],
                'default_currency' => $establishment['currency'],
                'default_timezone' => $establishment['timezone'],
                'default_locale' => $establishment['locale'],
            ]);
            $org->created_by = $owner->id;
            $org->save();

            if ($draftLogoPath !== null && Storage::disk('local')->exists($draftLogoPath)) {
                $target = "organizations/{$org->ulid}/".basename($draftLogoPath);
                Storage::disk('local')->move($draftLogoPath, $target);
                $org->forceFill(['logo_path' => $target])->save();
            }

            $est = new Establishment([
                ...array_intersect_key($establishment, array_flip(Establishment::EDITABLE)),
                ...array_intersect_key($configuration, array_flip(Establishment::EDITABLE)),
            ]);
            $est->organization_id = $org->id;
            $est->save();

            $membership = new Membership([
                'organization_id' => $org->id,
                'user_id' => $owner->id,
                'role_id' => Role::byKey(RoleKey::Owner)->id,
                'all_establishments' => true,
            ]);
            $membership->save();

            $owner->forceFill(['current_organization_id' => $org->id, 'current_establishment_id' => $est->id])->save();

            $this->audit->handle('organization.created', $owner, $org->id, $org);
            $this->audit->handle('establishment.created', $owner, $org->id, $est, [], $est->id);
            $this->startSubscription->handle($org, $owner);

            return [$org, $est];
        });
    }
}
