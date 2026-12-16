<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Billing\Enums\BillingCycle;
use App\Domain\Billing\Enums\SubscriptionStatus;
use App\Domain\Billing\Models\Plan;
use App\Domain\Billing\Models\Subscription;
use App\Domain\Billing\Models\SubscriptionEvent;
use App\Domain\Billing\Notifications\SubscriptionStatusNotification;
use App\Domain\Platform\Settings\PlatformSettings;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cycle de vie des abonnements. Aucune opération de paiement réelle : les
 * renouvellements sont enregistrés manuellement par l'administration.
 */
final class SubscriptionManager
{
    public function __construct(
        private readonly RecordAudit $audit,
        private readonly PlatformSettings $settings,
    ) {}

    public function current(Organization $organization): ?Subscription
    {
        return Subscription::query()->with('plan')->where('organization_id', $organization->id)->current()->latest('id')->first();
    }

    public function assign(Organization $organization, Plan $plan, BillingCycle $cycle, ?int $trialDays = null, ?User $by = null): Subscription
    {
        if (! $plan->is_active) {
            throw ValidationException::withMessages(['plan' => 'Cette offre est inactive.']);
        }
        $this->ensurePriceDefined($plan, $cycle);

        return DB::transaction(function () use ($organization, $plan, $cycle, $trialDays, $by): Subscription {
            Organization::query()->whereKey($organization->id)->lockForUpdate()->first();
            if ($this->current($organization) !== null) {
                throw ValidationException::withMessages(['plan' => 'Cette organisation a déjà un abonnement en cours : utilisez le changement d\'offre.']);
            }
            $trialDays ??= $plan->trial_days;
            $now = now();
            $trialing = $trialDays > 0;

            $subscription = Subscription::query()->create([
                'organization_id' => $organization->id,
                'plan_id' => $plan->id,
                'plan_version' => $plan->version,
                'status' => $trialing ? SubscriptionStatus::Trialing : SubscriptionStatus::Active,
                'billing_cycle' => $cycle,
                'price_minor' => $this->priceFor($plan, $cycle),
                'currency' => $plan->currency,
                'terms' => $plan->terms(),
                'trial_ends_at' => $trialing ? $now->copy()->addDays($trialDays) : null,
                'current_period_start' => $trialing ? null : $now,
                'current_period_end' => $trialing ? null : $this->periodEnd($now, $cycle),
                'had_trial' => $trialing,
                'created_by' => $by?->id,
            ]);
            $this->event($subscription, 'assigned', null, $subscription->status, $by, ['plan' => $plan->code, 'cycle' => $cycle->value, 'trial_days' => $trialDays]);
            if ($subscription->status === SubscriptionStatus::Active) {
                $this->notifyOwners($subscription, 'activated');
            }

            return $subscription;
        });
    }

    /** Renouvellement manuel (enregistrement administratif, aucun paiement). */
    public function renew(Subscription $subscription, ?User $by = null): Subscription
    {
        $this->assertStatus($subscription, [SubscriptionStatus::Active, SubscriptionStatus::PastDue, SubscriptionStatus::Expired, SubscriptionStatus::Trialing]);
        if ($subscription->status === SubscriptionStatus::Expired && Subscription::query()->where('organization_id', $subscription->organization_id)->current()->exists()) {
            throw ValidationException::withMessages(['subscription' => 'Un autre abonnement est déjà en cours pour cette organisation.']);
        }

        return DB::transaction(function () use ($subscription, $by): Subscription {
            $from = $subscription->status;
            $start = $subscription->current_period_end !== null && $subscription->current_period_end->isFuture()
                ? $subscription->current_period_end
                : now();
            $wasTrial = $from === SubscriptionStatus::Trialing || ($subscription->had_trial && $subscription->converted_at === null);
            $subscription->fill([
                'status' => SubscriptionStatus::Active,
                'current_period_start' => $start,
                'current_period_end' => $this->periodEnd($start, $subscription->billing_cycle),
                'past_due_since' => null,
                'ended_at' => null,
                'trial_ends_at' => $from === SubscriptionStatus::Trialing ? now() : $subscription->trial_ends_at,
                'converted_at' => $wasTrial ? now() : $subscription->converted_at,
            ])->save();
            $this->event($subscription, 'renewed', $from, SubscriptionStatus::Active, $by, ['period_end' => $subscription->current_period_end?->toIso8601String()]);
            $this->notifyOwners($subscription, $from === SubscriptionStatus::Active ? 'renewed' : 'activated');

            return $subscription;
        });
    }

    public function suspend(Subscription $subscription, string $reason, ?User $by = null): Subscription
    {
        $this->assertStatus($subscription, [SubscriptionStatus::Trialing, SubscriptionStatus::Active, SubscriptionStatus::PastDue]);
        $from = $subscription->status;
        $subscription->fill(['status' => SubscriptionStatus::Suspended, 'suspended_at' => now()])->save();
        $this->event($subscription, 'suspended', $from, SubscriptionStatus::Suspended, $by, ['reason' => $reason]);

        return $subscription;
    }

    public function reactivate(Subscription $subscription, ?User $by = null): Subscription
    {
        $this->assertStatus($subscription, [SubscriptionStatus::Suspended]);
        $to = $subscription->trial_ends_at?->isFuture() && $subscription->converted_at === null
            ? SubscriptionStatus::Trialing
            : SubscriptionStatus::Active;
        if ($to === SubscriptionStatus::Active && ($subscription->current_period_end === null || $subscription->current_period_end->isPast())) {
            $subscription->current_period_start = now();
            $subscription->current_period_end = $this->periodEnd(now(), $subscription->billing_cycle);
        }
        $subscription->fill(['status' => $to, 'suspended_at' => null])->save();
        $this->event($subscription, 'reactivated', SubscriptionStatus::Suspended, $to, $by);

        return $subscription;
    }

    public function cancel(Subscription $subscription, string $reason, ?User $by = null): Subscription
    {
        $this->assertStatus($subscription, [SubscriptionStatus::Trialing, SubscriptionStatus::Active, SubscriptionStatus::PastDue, SubscriptionStatus::Suspended]);
        $from = $subscription->status;
        $subscription->fill(['status' => SubscriptionStatus::Canceled, 'canceled_at' => now(), 'ended_at' => now()])->save();
        $this->event($subscription, 'canceled', $from, SubscriptionStatus::Canceled, $by, ['reason' => $reason]);

        return $subscription;
    }

    /** Changement d'offre : les nouvelles conditions sont figées à cet instant. */
    public function changePlan(Subscription $subscription, Plan $plan, BillingCycle $cycle, ?User $by = null): Subscription
    {
        $this->assertStatus($subscription, [SubscriptionStatus::Trialing, SubscriptionStatus::Active, SubscriptionStatus::PastDue, SubscriptionStatus::Suspended]);
        if (! $plan->is_active) {
            throw ValidationException::withMessages(['plan' => 'Cette offre est inactive.']);
        }
        $this->ensurePriceDefined($plan, $cycle);
        $before = ['plan' => $subscription->terms['plan_code'], 'version' => $subscription->plan_version, 'cycle' => $subscription->billing_cycle->value];
        $subscription->fill([
            'plan_id' => $plan->id,
            'plan_version' => $plan->version,
            'billing_cycle' => $cycle,
            'price_minor' => $this->priceFor($plan, $cycle),
            'currency' => $plan->currency,
            'terms' => $plan->terms(),
        ])->save();
        $this->event($subscription, 'plan_changed', $subscription->status, $subscription->status, $by, [
            'before' => $before,
            'after' => ['plan' => $plan->code, 'version' => $plan->version, 'cycle' => $cycle->value],
        ]);

        return $subscription;
    }

    /** Application volontaire de la version courante de l'offre à un contrat. */
    public function applyCurrentPlanVersion(Subscription $subscription, ?User $by = null): Subscription
    {
        $plan = $subscription->plan;

        return $this->changePlan($subscription, $plan, $subscription->billing_cycle, $by);
    }

    /**
     * Échéances : essais terminés, périodes échues, expiration après la durée
     * de grâce, rappels de fin d'essai.
     *
     * @return array{trial_ended: int, period_ended: int, expired: int, reminders: int}
     */
    public function sweep(?Carbon $now = null): array
    {
        $now ??= now();
        $grace = (int) $this->settings->get('commercial', 'grace_days', 7);
        $reminderDays = (int) $this->settings->get('notifications', 'trial_reminder_days', 3);
        $stats = ['trial_ended' => 0, 'period_ended' => 0, 'expired' => 0, 'reminders' => 0];

        Subscription::query()->where('status', SubscriptionStatus::Trialing)->where('trial_ends_at', '<=', $now)
            ->each(function (Subscription $s) use ($now, &$stats): void {
                $s->fill(['status' => SubscriptionStatus::PastDue, 'past_due_since' => $now])->save();
                $this->event($s, 'trial_ended', SubscriptionStatus::Trialing, SubscriptionStatus::PastDue);
                $stats['trial_ended']++;
            });

        Subscription::query()->where('status', SubscriptionStatus::Active)
            ->where('billing_cycle', '!=', BillingCycle::Free)
            ->where('current_period_end', '<=', $now)
            ->each(function (Subscription $s) use ($now, &$stats): void {
                $s->fill(['status' => SubscriptionStatus::PastDue, 'past_due_since' => $now])->save();
                $this->event($s, 'period_ended', SubscriptionStatus::Active, SubscriptionStatus::PastDue);
                $stats['period_ended']++;
            });

        Subscription::query()->where('status', SubscriptionStatus::PastDue)
            ->where('past_due_since', '<=', $now->copy()->subDays($grace))
            ->each(function (Subscription $s) use ($now, &$stats): void {
                $s->fill(['status' => SubscriptionStatus::Expired, 'ended_at' => $now])->save();
                $this->event($s, 'expired', SubscriptionStatus::PastDue, SubscriptionStatus::Expired);
                $stats['expired']++;
            });

        Subscription::query()->where('status', SubscriptionStatus::Trialing)
            ->whereNull('trial_reminder_sent_at')
            ->whereBetween('trial_ends_at', [$now, $now->copy()->addDays($reminderDays)])
            ->each(function (Subscription $s) use ($now, &$stats): void {
                $s->forceFill(['trial_reminder_sent_at' => $now])->save();
                $this->notifyOwners($s, 'trial_ending');
                $stats['reminders']++;
            });

        return $stats;
    }

    public function priceFor(Plan $plan, BillingCycle $cycle): ?int
    {
        return match ($cycle) {
            BillingCycle::Free => 0,
            BillingCycle::Monthly => $plan->price_monthly_minor,
            BillingCycle::Yearly => $plan->price_yearly_minor,
        };
    }

    private function ensurePriceDefined(Plan $plan, BillingCycle $cycle): void
    {
        if ($cycle !== BillingCycle::Free && $this->priceFor($plan, $cycle) === null) {
            throw ValidationException::withMessages([
                'billing_cycle' => "Le tarif {$cycle->label()} de l'offre {$plan->name} n'est pas défini : définissez-le ou choisissez « Gratuit ».",
            ]);
        }
    }

    private function periodEnd(Carbon $start, BillingCycle $cycle): ?Carbon
    {
        return match ($cycle) {
            BillingCycle::Free => null,
            BillingCycle::Monthly => $start->copy()->addMonthNoOverflow(),
            BillingCycle::Yearly => $start->copy()->addYearNoOverflow(),
        };
    }

    /** @param list<SubscriptionStatus> $allowed */
    private function assertStatus(Subscription $subscription, array $allowed): void
    {
        if (! in_array($subscription->status, $allowed, true)) {
            throw ValidationException::withMessages([
                'subscription' => "Action impossible pour un abonnement « {$subscription->status->label()} ».",
            ]);
        }
    }

    /** @param array<string, mixed> $data */
    private function event(Subscription $subscription, string $type, ?SubscriptionStatus $from, ?SubscriptionStatus $to, ?User $by = null, array $data = []): void
    {
        SubscriptionEvent::query()->create([
            'subscription_id' => $subscription->id,
            'organization_id' => $subscription->organization_id,
            'type' => $type,
            'from_status' => $from?->value,
            'to_status' => $to?->value,
            'data' => $data,
            'user_id' => $by?->id,
        ]);
        $this->audit->handle('subscription.'.$type, $by, $subscription->organization_id, $subscription, $data + ['from' => $from?->value, 'to' => $to?->value]);
    }

    /** @param 'activated'|'renewed'|'trial_ending' $kind */
    private function notifyOwners(Subscription $subscription, string $kind): void
    {
        $subscription->loadMissing('organization');
        foreach (OrganizationRecipients::owners($subscription->organization) as $owner) {
            $owner->notify(new SubscriptionStatusNotification($subscription, $kind));
        }
    }
}
