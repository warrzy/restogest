<?php

declare(strict_types=1);

namespace App\Domain\Billing\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $subscription_id
 * @property int $organization_id
 * @property string $type
 * @property string|null $from_status
 * @property string|null $to_status
 * @property array<string, mixed> $data
 * @property int|null $user_id
 * @property Carbon $created_at
 * @property-read User|null $user
 */
final class SubscriptionEvent extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'created_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
