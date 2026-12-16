<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Support\Database\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Taux de taxe défini par l'organisation (aucun taux prérempli).
 *
 * @property int $id
 * @property string $ulid
 * @property int $organization_id
 * @property string $name
 * @property int $rate_bp
 * @property bool $is_active
 * @property bool $is_default
 * @property Carbon $created_at
 */
final class TaxRate extends Model
{
    use HasPublicUlid;

    protected $guarded = ['id', 'ulid', 'organization_id'];

    protected function casts(): array
    {
        return ['rate_bp' => 'integer', 'is_active' => 'boolean', 'is_default' => 'boolean'];
    }

    /** « 18 % », « 5,5 % » : affichage sans calcul flottant. */
    public function label(): string
    {
        $units = intdiv($this->rate_bp, 100);
        $decimals = rtrim(str_pad((string) ($this->rate_bp % 100), 2, '0', STR_PAD_LEFT), '0');

        return $units.($decimals !== '' ? ','.$decimals : '').' %';
    }
}
