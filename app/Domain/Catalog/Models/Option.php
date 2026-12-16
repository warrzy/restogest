<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $option_group_id
 * @property string $name
 * @property int $price_delta_minor
 * @property int $sort_order
 */
final class Option extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['price_delta_minor' => 'integer', 'sort_order' => 'integer'];
    }
}
