<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Support\Database\HasPublicUlid;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Groupe de suppléments (ex. « Accompagnement », 0 à 2 choix).
 *
 * @property int $id
 * @property string $ulid
 * @property int $organization_id
 * @property string $name
 * @property int $min_select
 * @property int $max_select
 * @property-read Collection<int, Option> $options
 */
final class OptionGroup extends Model
{
    use HasPublicUlid;

    protected $guarded = ['id', 'ulid', 'organization_id'];

    protected function casts(): array
    {
        return ['min_select' => 'integer', 'max_select' => 'integer'];
    }

    /** @return HasMany<Option, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(Option::class)->orderBy('sort_order')->orderBy('id');
    }
}
