<?php

declare(strict_types=1);

namespace App\Domain\Billing\Models;

use App\Domain\Billing\Enums\BillingCycle;
use App\Domain\Billing\Enums\SubscriptionStatus;
use App\Domain\Tenancy\Models\Organization;
use App\Support\Database\HasPublicUlid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ulid
 * @property int $organization_id
 * @property int $plan_id
 * @property int $plan_version
 * @property SubscriptionStatus $status
 * @property BillingCycle $billing_cycle
 * @property int|null $price_minor
 * @property string $currency
 * @property array{plan_code: string, plan_name: string, plan_version: int, currency: string, limits: array<string, int|null>, features: list<string>} $terms
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $current_period_start
 * @property Carbon|null $current_period_end
 * @property Carbon|null $past_due_since
 * @property Carbon|null $suspended_at
 * @property Carbon|null $canceled_at
 * @property Carbon|null $ended_at
 * @property Carbon|null $trial_reminder_sent_at
 * @property bool $had_trial
 * @property Carbon|null $converted_at
 * @property int|null $created_by
 * @property Carbon $created_at
 * @property-read Plan $plan
 * @property-read Organization $organization
 */
final class Subscription extends Model
{
    use HasPublicUlid;

    protected $guarded = ['id', 'ulid'];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'billing_cycle' => BillingCycle::class,
            'price_minor' => 'integer',
            'plan_version' => 'integer',
            'terms' => 'array',
            'trial_ends_at' => 'datetime',
            'current_period_start' => 'datetime',
            'current_period_end' => 'datetime',
            'past_due_since' => 'datetime',
            'suspended_at' => 'datetime',
            'canceled_at' => 'datetime',
            'ended_at' => 'datetime',
            'trial_reminder_sent_at' => 'datetime',
            'converted_at' => 'datetime',
            'had_trial' => 'boolean',
        ];
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return HasMany<SubscriptionEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(SubscriptionEvent::class)->orderByDesc('id');
    }

    /** @param Builder<Subscription> $query */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereIn('status', SubscriptionStatus::currentValues());
    }

    public function limit(string $key): ?int
    {
        $value = $this->terms['limits'][$key] ?? null;

        return $value === null ? null : (int) $value;
    }

    /** Montant mensualisé en unités mineures (abonnements actifs payants). */
    public function monthlyAmountMinor(): int
    {
        if ($this->price_minor === null) {
            return 0;
        }

        return match ($this->billing_cycle) {
            BillingCycle::Monthly => $this->price_minor,
            BillingCycle::Yearly => intdiv($this->price_minor, 12),
            BillingCycle::Free => 0,
        };
    }
}
