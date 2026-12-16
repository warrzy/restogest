<?php

declare(strict_types=1);

namespace App\Domain\Billing\Notifications;

use App\Domain\Billing\Models\Subscription;
use App\Support\Mail\PlatformMailMessage;
use App\Support\Mail\RetriesDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Activation, renouvellement et fin prochaine d'essai d'un abonnement. */
final class SubscriptionStatusNotification extends Notification implements ShouldQueue
{
    use Queueable, RetriesDelivery;

    /** @param 'activated'|'renewed'|'trial_ending' $kind */
    public function __construct(public readonly Subscription $subscription, public readonly string $kind)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $s = $this->subscription->loadMissing('organization');
        $org = $s->organization->name;
        $plan = $s->terms['plan_name'];

        return match ($this->kind) {
            'activated' => PlatformMailMessage::make('subscription_activated')
                ->subject("Votre abonnement {$plan} est actif — NABA RESTO")
                ->greeting('Bonjour,')
                ->line("L'abonnement {$plan} de « {$org} » est maintenant actif.")
                ->line($s->current_period_end !== null
                    ? 'Prochaine échéance : '.$s->current_period_end->format('d/m/Y').'.'
                    : 'Cet abonnement n\'a pas de date d\'échéance.')
                ->action('Ouvrir NABA RESTO', route('app.dashboard')),
            'renewed' => PlatformMailMessage::make('subscription_renewed')
                ->subject("Renouvellement confirmé — {$plan}")
                ->greeting('Bonjour,')
                ->line("L'abonnement {$plan} de « {$org} » a été renouvelé.")
                ->line('Nouvelle échéance : '.($s->current_period_end?->format('d/m/Y') ?? 'aucune').'.')
                ->action('Ouvrir NABA RESTO', route('app.dashboard')),
            default => PlatformMailMessage::make('trial_ending')
                ->subject('Votre période d\'essai se termine bientôt — NABA RESTO')
                ->greeting('Bonjour,')
                ->line("La période d'essai de « {$org} » (offre {$plan}) se termine le ".($s->trial_ends_at?->format('d/m/Y') ?? '—').'.')
                ->line('Contactez l\'équipe NABA RESTO pour choisir votre offre et poursuivre sans interruption. Vos données sont conservées.')
                ->action('Ouvrir NABA RESTO', route('app.dashboard')),
        };
    }
}
