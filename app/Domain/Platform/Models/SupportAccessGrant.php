<?php

declare(strict_types=1);

namespace App\Domain\Platform\Models;

use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use App\Support\Database\HasPublicUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Accès support temporaire, limité dans le temps, révocable et journalisé.
 *
 * @property int $id
 * @property string $ulid
 * @property int $organization_id
 * @property int $user_id
 * @property string $reason
 * @property string|null $ticket_reference
 * @property Carbon $expires_at
 * @property Carbon|null $revoked_at
 * @property int|null $revoked_by
 * @property Carbon $created_at
 * @property-read User $user
 * @property-read Organization $organization
 */
final class SupportAccessGrant extends Model
{
    use HasPublicUlid;

    protected $guarded = ['id', 'ulid'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @param Builder<SupportAccessGrant> $query */
    public function scopeValid(Builder $query): void
    {
        $query->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    public function isValid(): bool
    {
        return $this->revoked_at === null && $this->expires_at->isFuture();
    }
}
