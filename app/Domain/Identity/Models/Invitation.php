<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use App\Support\Database\HasPublicUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Invitation temporaire, à usage unique, révocable, liée à une adresse e-mail
 * et à une organisation. Seul le hachage SHA-256 du jeton est stocké.
 *
 * @property int $id
 * @property string $ulid
 * @property int $organization_id
 * @property string $email
 * @property int $role_id
 * @property bool $all_establishments
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $accepted_at
 * @property int|null $accepted_by
 * @property Carbon|null $revoked_at
 * @property int|null $invited_by
 * @property Carbon|null $last_sent_at
 * @property int $send_count
 * @property Carbon $created_at
 * @property-read Organization $organization
 * @property-read Role $role
 * @property-read User|null $inviter
 * @property-read Collection<int, Establishment> $establishments
 */
final class Invitation extends Model
{
    use HasPublicUlid;

    public const int VALIDITY_DAYS = 7;

    protected $guarded = ['id', 'ulid'];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'all_establishments' => 'boolean',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'send_count' => 'integer',
        ];
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** @return BelongsTo<User, $this> */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /** @return BelongsToMany<Establishment, $this> */
    public function establishments(): BelongsToMany
    {
        return $this->belongsToMany(Establishment::class, 'invitation_establishments', 'invitation_id', 'establishment_id')
            ->withPivot('organization_id');
    }

    /** @param Builder<Invitation> $query */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    public function status(): string
    {
        return match (true) {
            $this->accepted_at !== null => 'accepted',
            $this->revoked_at !== null => 'revoked',
            $this->expires_at->isPast() => 'expired',
            default => 'pending',
        };
    }

    public function isPending(): bool
    {
        return $this->status() === 'pending';
    }
}
