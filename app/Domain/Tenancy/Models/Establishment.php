<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Models;

use App\Domain\Identity\Models\Membership;
use App\Domain\Tenancy\Enums\EstablishmentType;
use App\Support\Database\HasPublicUlid;
use Database\Factories\EstablishmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $ulid
 * @property int $organization_id
 * @property string $name
 * @property EstablishmentType $type
 * @property string $address
 * @property string $city
 * @property string $country_code
 * @property string $currency
 * @property string $timezone
 * @property string $locale
 * @property string|null $phone
 * @property bool $offers_dine_in
 * @property bool $offers_takeaway
 * @property bool $offers_delivery
 * @property bool $uses_table_management
 * @property bool $uses_inventory
 * @property string $price_display
 * @property bool $is_active
 * @property-read Organization $organization
 */
final class Establishment extends Model
{
    /** @use HasFactory<EstablishmentFactory> */
    use HasFactory, HasPublicUlid;

    /** Attributs modifiables par les formulaires (jamais organization_id). */
    public const array EDITABLE = [
        'name', 'type', 'address', 'city', 'country_code', 'currency', 'timezone', 'locale', 'phone',
        'offers_dine_in', 'offers_takeaway', 'offers_delivery', 'uses_table_management', 'uses_inventory',
        'price_display',
    ];

    protected $guarded = ['id', 'ulid', 'organization_id', 'is_active'];

    protected function casts(): array
    {
        return [
            'type' => EstablishmentType::class,
            'offers_dine_in' => 'boolean',
            'offers_takeaway' => 'boolean',
            'offers_delivery' => 'boolean',
            'uses_table_management' => 'boolean',
            'uses_inventory' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): EstablishmentFactory
    {
        return EstablishmentFactory::new();
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return HasMany<OpeningHour, $this> */
    public function openingHours(): HasMany
    {
        return $this->hasMany(OpeningHour::class)->orderBy('weekday')->orderBy('opens_at');
    }

    /** @return HasMany<ClosureDay, $this> */
    public function closureDays(): HasMany
    {
        return $this->hasMany(ClosureDay::class)->orderBy('date');
    }

    /** @return BelongsToMany<Membership, $this> */
    public function assignedMemberships(): BelongsToMany
    {
        return $this->belongsToMany(Membership::class, 'establishment_assignments', 'establishment_id', 'membership_id')
            ->withTimestamps();
    }

    /** @return list<string> */
    public function serviceLabels(): array
    {
        return array_values(array_filter([
            $this->offers_dine_in ? 'Sur place' : null,
            $this->offers_takeaway ? 'À emporter' : null,
            $this->offers_delivery ? 'Livraison' : null,
        ]));
    }
}
