<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Enums\BillingCycle;
use App\Domain\Billing\Models\Plan;
use App\Domain\Billing\SubscriptionManager;
use App\Domain\Platform\Settings\PlatformSettings;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;

/**
 * À la création d'une organisation : période d'essai sur l'offre par défaut
 * des paramètres d'inscription (si elle existe et est active).
 */
final readonly class StartDefaultSubscription
{
    public function __construct(private PlatformSettings $settings, private SubscriptionManager $subscriptions) {}

    public function handle(Organization $organization, ?User $by = null): void
    {
        $code = $this->settings->get('registration', 'default_plan_code');
        $plan = is_string($code) ? Plan::query()->where('code', $code)->where('is_active', true)->first() : null;
        if ($plan === null || $this->subscriptions->current($organization) !== null) {
            return;
        }
        $trialDays = (int) $this->settings->get('registration', 'trial_days', $plan->trial_days);
        $this->subscriptions->assign($organization, $plan, BillingCycle::Free, max(0, $trialDays), $by);
    }
}
