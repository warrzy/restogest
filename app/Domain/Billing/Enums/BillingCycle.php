<?php

declare(strict_types=1);

namespace App\Domain\Billing\Enums;

enum BillingCycle: string
{
    case Free = 'free';
    case Monthly = 'monthly';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Gratuit',
            self::Monthly => 'Mensuel',
            self::Yearly => 'Annuel',
        };
    }
}
