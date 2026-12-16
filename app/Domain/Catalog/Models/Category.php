<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Support\Database\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $ulid
 * @property int $organization_id
 * @property string $name
 * @property string $color
 * @property int $sort_order
 * @property bool $is_active
 */
final class Category extends Model
{
    use HasPublicUlid;

    public const array COLORS = ['emerald', 'gold', 'clay', 'indigo', 'rose', 'sky', 'slate'];

    protected $table = 'catalog_categories';

    protected $guarded = ['id', 'ulid', 'organization_id'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }
}
