<?php

declare(strict_types=1);

namespace App\Domain\Platform\Notifications;

use App\Support\Mail\PlatformMailMessage;
use App\Support\Mail\RetriesDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class WelcomeNotification extends Notification implements ShouldQueue
{
    use Queueable, RetriesDelivery;

    public function __construct(public readonly string $organizationName)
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
        return PlatformMailMessage::make('welcome')
            ->subject('Bienvenue sur NABA RESTO')
            ->greeting('Bienvenue !')
            ->line("Votre organisation « {$this->organizationName} » et votre premier établissement sont prêts.")
            ->line('Prochaines étapes : invitez votre équipe, complétez vos horaires et préparez votre carte.')
            ->action('Ouvrir mon espace', route('app.dashboard'));
    }
}
