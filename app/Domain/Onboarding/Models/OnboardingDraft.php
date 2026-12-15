<?php

declare(strict_types=1);

namespace App\Domain\Onboarding\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Brouillon d'onboarding (reprise d'un parcours interrompu).
 *
 * @property int $id
 * @property int $user_id
 * @property int $step
 * @property array<string, mixed> $data
 * @property int|null $organization_id
 * @property Carbon|null $completed_at
 */
final class OnboardingDraft extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'step' => 'integer',
            'data' => 'array',
            'completed_at' => 'datetime',
        ];
    }
}
