<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use App\Support\Database\HasPublicUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Appartenance d'un utilisateur à une organisation, avec un rôle.
 *
 * @property int $id
 * @property string $ulid
 * @property int $organization_id
 * @property int $user_id
 * @property int $role_id
 * @property bool $all_establishments
 * @property Carbon|null $deactivated_at
 * @property int|null $invited_by
 * @property Carbon $created_at
 * @property-read User $user
 * @property-read Role $role
 * @property-read Organization $organization
 * @property-read Collection<int, Establishment> $establishments
 */
final class Membership extends Model
{
    use HasPublicUlid;

    protected $table = 'organization_memberships';

    protected $guarded = ['id', 'ulid'];

    protected function casts(): array
    {
        return [
            'all_establishments' => 'boolean',
            'deactivated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsToMany<Establishment, $this> */
    public function establishments(): BelongsToMany
    {
        return $this->belongsToMany(Establishment::class, 'establishment_assignments', 'membership_id', 'establishment_id')
            ->withPivot('organization_id')
            ->withTimestamps();
    }

    /** @param Builder<Membership> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('deactivated_at');
    }

    public function isActive(): bool
    {
        return $this->deactivated_at === null;
    }

    public function isOwner(): bool
    {
        return $this->role->key === RoleKey::Owner->value;
    }

    /** L'appartenance couvre-t-elle tous les établissements ? */
    public function coversAllEstablishments(): bool
    {
        return $this->all_establishments || $this->role->isOrganizationWide();
    }

    /**
     * Rattache des établissements (de la même organisation uniquement :
     * garanti aussi par la clé étrangère composite).
     *
     * @param  list<int>  $establishmentIds
     */
    public function syncEstablishments(array $establishmentIds): void
    {
        $this->establishments()->sync(
            collect($establishmentIds)->mapWithKeys(fn (int $id): array => [$id => ['organization_id' => $this->organization_id]])->all(),
        );
    }
}
