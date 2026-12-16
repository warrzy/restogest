<?php

declare(strict_types=1);

namespace App\Domain\Identity\Notifications;

use App\Domain\Identity\Models\Invitation;
use App\Support\Mail\PlatformMailMessage;
use App\Support\Mail\RetriesDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Envoyée de manière asynchrone. Le jeton en clair n'existe qu'ici (et dans
 * la file) : seul son hachage est stocké en base.
 */
final class InvitationNotification extends Notification implements ShouldQueue
{
    use Queueable, RetriesDelivery;

    public function __construct(
        public readonly Invitation $invitation,
        #[\SensitiveParameter] public readonly string $token,
    ) {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $invitation = $this->invitation->loadMissing(['organization', 'role', 'inviter']);
        $inviter = $invitation->inviter->name ?? 'Un administrateur';

        return PlatformMailMessage::make('invitation')
            ->subject("Invitation à rejoindre {$invitation->organization->name} sur NABA RESTO")
            ->greeting('Bonjour,')
            ->line("{$inviter} vous invite à rejoindre « {$invitation->organization->name} » en tant que {$invitation->role->name}.")
            ->action("Accepter l'invitation", route('invitations.show', ['token' => $this->token]))
            ->line('Cette invitation expire le '.$invitation->expires_at->utc()->format('d/m/Y à H:i').' (UTC).')
            ->line('Si vous ne connaissez pas cette organisation, ignorez ce message.');
    }
}
