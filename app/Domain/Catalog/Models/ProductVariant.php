<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $product_id
 * @property string $name
 * @property int $price_minor
 * @property int $sort_order
 */
final class ProductVariant extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['price_minor' => 'integer', 'sort_order' => 'integer'];
    }
}
