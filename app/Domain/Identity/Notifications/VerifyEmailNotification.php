<?php

declare(strict_types=1);

namespace App\Domain\Identity\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

final class VerifyEmailNotification extends VerifyEmail
{
    /** @param mixed $notifiable */
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirmez votre adresse e-mail — NABA RESTO')
            ->greeting('Bonjour,')
            ->line('Merci de votre inscription sur NABA RESTO. Confirmez votre adresse e-mail pour sécuriser votre compte.')
            ->action('Confirmer mon adresse e-mail', $this->verificationUrl($notifiable))
            ->line('Ce lien expire dans '.config('auth.verification.expire', 60).' minutes.')
            ->line("Si vous n'avez pas créé de compte, ignorez ce message.")
            ->salutation("L'équipe NABA RESTO");
    }
}
