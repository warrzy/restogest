<?php

declare(strict_types=1);

namespace App\Domain\Billing\Enums;

enum SubscriptionStatus: string
{
    case Trialing = 'trialing';
    case Active = 'active';
    case PastDue = 'past_due';
    case Suspended = 'suspended';
    case Canceled = 'canceled';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Trialing => 'Essai',
            self::Active => 'Actif',
            self::PastDue => 'Impayé',
            self::Suspended => 'Suspendu',
            self::Canceled => 'Résilié',
            self::Expired => 'Expiré',
        };
    }

    /** Statut non terminal : l'abonnement reste « courant » pour l'organisation. */
    public function isCurrent(): bool
    {
        return in_array($this, [self::Trialing, self::Active, self::PastDue, self::Suspended], true);
    }

    /** @return list<string> */
    public static function currentValues(): array
    {
        return [self::Trialing->value, self::Active->value, self::PastDue->value, self::Suspended->value];
    }
}
