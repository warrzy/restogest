<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Support\Database\HasPublicUlid;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property int $organization_id
 * @property int $category_id
 * @property int|null $tax_rate_id
 * @property string $name
 * @property string|null $description
 * @property string|null $sku
 * @property int $price_minor
 * @property string $currency
 * @property bool $is_available
 * @property int $sort_order
 * @property Carbon $updated_at
 * @property-read Category $category
 * @property-read TaxRate|null $taxRate
 * @property-read Collection<int, ProductVariant> $variants
 * @property-read Collection<int, OptionGroup> $optionGroups
 */
final class Product extends Model
{
    use HasPublicUlid;

    protected $guarded = ['id', 'ulid', 'organization_id', 'currency'];

    protected function casts(): array
    {
        return ['price_minor' => 'integer', 'is_available' => 'boolean', 'sort_order' => 'integer'];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<TaxRate, $this> */
    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsToMany<OptionGroup, $this> */
    public function optionGroups(): BelongsToMany
    {
        return $this->belongsToMany(OptionGroup::class, 'product_option_group')->withPivot(['organization_id', 'sort_order'])->orderByPivot('sort_order');
    }
}
