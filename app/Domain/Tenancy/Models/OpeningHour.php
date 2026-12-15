<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $establishment_id
 * @property int $weekday
 * @property string $opens_at
 * @property string $closes_at
 */
final class OpeningHour extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['weekday' => 'integer'];
    }
}
