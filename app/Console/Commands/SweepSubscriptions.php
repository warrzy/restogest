<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Billing\SubscriptionManager;
use Illuminate\Console\Command;

final class SweepSubscriptions extends Command
{
    protected $signature = 'naba:subscriptions:sweep';

    protected $description = 'Applique les échéances des abonnements (fin d\'essai, impayés, expiration) et envoie les rappels.';

    public function handle(SubscriptionManager $subscriptions): int
    {
        $stats = $subscriptions->sweep();
        $this->info(sprintf(
            'Essais terminés : %d · Périodes échues : %d · Expirés : %d · Rappels : %d',
            $stats['trial_ended'], $stats['period_ended'], $stats['expired'], $stats['reminders'],
        ));

        return self::SUCCESS;
    }
}
