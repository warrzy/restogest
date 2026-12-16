<?php

declare(strict_types=1);

namespace App\Domain\Identity\Notifications;

use App\Support\Mail\PlatformMailMessage;
use App\Support\Mail\RetriesDelivery;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;

final class ResetPasswordNotification extends ResetPassword
{
    use RetriesDelivery;

    /** @param mixed $notifiable */
    public function toMail($notifiable): MailMessage
    {
        $minutes = config('auth.passwords.users.expire');

        return PlatformMailMessage::make('reset_password')
            ->subject('Réinitialisation de votre mot de passe — NABA RESTO')
            ->greeting('Bonjour,')
            ->line('Vous avez demandé la réinitialisation du mot de passe de votre compte NABA RESTO.')
            ->action('Choisir un nouveau mot de passe', $this->resetUrl($notifiable))
            ->line("Ce lien expire dans {$minutes} minutes.")
            ->line("Si vous n'êtes pas à l'origine de cette demande, aucune action n'est nécessaire.");
    }
}
