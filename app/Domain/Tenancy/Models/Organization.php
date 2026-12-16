<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Models;

use App\Domain\Billing\Models\Subscription;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Models\Membership;
use App\Models\User;
use App\Support\Database\HasPublicUlid;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Tenant : organisation possédant un ou plusieurs établissements.
 *
 * @property int $id
 * @property string $ulid
 * @property string $name
 * @property string|null $legal_name
 * @property string|null $legal_form
 * @property string|null $rccm
 * @property string|null $tax_id
 * @property array<string, string> $regulatory
 * @property string $country_code
 * @property string $city
 * @property string $address
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $logo_path
 * @property string $default_currency
 * @property string $default_timezone
 * @property string $default_locale
 * @property int|null $created_by
 * @property Carbon|null $archived_at
 * @property Carbon|null $suspended_at
 * @property string|null $suspension_reason
 * @property Carbon $created_at
 */
final class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory, HasPublicUlid;

    protected $guarded = ['id', 'ulid', 'archived_at', 'created_by', 'logo_path', 'suspended_at', 'suspension_reason'];

    protected function casts(): array
    {
        return [
            'regulatory' => 'array',
            'archived_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    protected static function newFactory(): OrganizationFactory
    {
        return OrganizationFactory::new();
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /** @return HasMany<Establishment, $this> */
    public function establishments(): HasMany
    {
        return $this->hasMany(Establishment::class);
    }

    /** @return HasMany<Membership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /** @return HasMany<Invitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @param Builder<Organization> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }
}
