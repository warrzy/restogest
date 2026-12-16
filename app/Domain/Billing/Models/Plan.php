<?php

declare(strict_types=1);

namespace App\Domain\Billing\Models;

use App\Support\Database\HasPublicUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Offre commerciale configurable. Les montants sont des entiers en unités
 * mineures (null = tarif à définir) ; les limites null signifient « illimité ».
 *
 * @property int $id
 * @property string $ulid
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property int|null $price_monthly_minor
 * @property int|null $price_yearly_minor
 * @property string $currency
 * @property int $trial_days
 * @property int|null $max_establishments
 * @property int|null $max_users
 * @property int|null $max_registers
 * @property int|null $max_products
 * @property int|null $storage_mb
 * @property list<string> $features
 * @property bool $is_active
 * @property bool $is_public
 * @property int $sort_order
 * @property int $version
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
final class Plan extends Model
{
    use HasPublicUlid;

    public const array LIMIT_FIELDS = ['max_establishments', 'max_users', 'max_registers', 'max_products', 'storage_mb'];

    protected $guarded = ['id', 'ulid', 'version'];

    protected function casts(): array
    {
        return [
            'price_monthly_minor' => 'integer',
            'price_yearly_minor' => 'integer',
            'trial_days' => 'integer',
            'max_establishments' => 'integer',
            'max_users' => 'integer',
            'max_registers' => 'integer',
            'max_products' => 'integer',
            'storage_mb' => 'integer',
            'features' => 'array',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
            'sort_order' => 'integer',
            'version' => 'integer',
        ];
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /** @param Builder<Plan> $query */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Conditions figées dans un abonnement : un changement ultérieur de l'offre
     * ne modifie jamais silencieusement un contrat existant.
     *
     * @return array<string, mixed>
     */
    public function terms(): array
    {
        return [
            'plan_code' => $this->code,
            'plan_name' => $this->name,
            'plan_version' => $this->version,
            'currency' => $this->currency,
            'price_monthly_minor' => $this->price_monthly_minor,
            'price_yearly_minor' => $this->price_yearly_minor,
            'trial_days' => $this->trial_days,
            'limits' => array_combine(self::LIMIT_FIELDS, array_map(fn (string $f) => $this->{$f}, self::LIMIT_FIELDS)),
            'features' => $this->features,
        ];
    }
}
