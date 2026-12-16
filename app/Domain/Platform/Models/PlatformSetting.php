<?php

declare(strict_types=1);

namespace App\Domain\Platform\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Paramètres de la plateforme par groupe. Les secrets sont chiffrés et ne
 * sont jamais transmis à l'interface.
 *
 * @property string $group
 * @property array<string, mixed> $values
 * @property array<string, string>|null $secrets
 * @property int|null $updated_by
 * @property Carbon $updated_at
 */
final class PlatformSetting extends Model
{
    protected $primaryKey = 'group';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['values' => 'array', 'secrets' => 'encrypted:array'];
    }
}
