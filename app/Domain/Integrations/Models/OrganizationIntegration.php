<?php

declare(strict_types=1);

namespace App\Domain\Integrations\Models;

use App\Domain\Tenancy\Models\Organization;
use App\Support\Database\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property int $organization_id
 * @property string $connector
 * @property string $status
 * @property array<string, string>|null $config
 * @property Carbon|null $enabled_at
 * @property Carbon|null $revoked_at
 * @property Carbon|null $last_synced_at
 * @property string|null $last_error
 * @property Carbon $updated_at
 * @property-read Organization $organization
 */
final class OrganizationIntegration extends Model
{
    use HasPublicUlid;

    protected $guarded = ['id', 'ulid'];

    protected $hidden = ['config'];

    protected function casts(): array
    {
        return [
            'config' => 'encrypted:array',
            'enabled_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return HasMany<IntegrationSyncLog, $this> */
    public function syncLogs(): HasMany
    {
        return $this->hasMany(IntegrationSyncLog::class)->orderByDesc('id');
    }
}
