<?php

declare(strict_types=1);

namespace App\Domain\Identity\Notifications;

use App\Support\Mail\PlatformMailMessage;
use App\Support\Mail\RetriesDelivery;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

final class VerifyEmailNotification extends VerifyEmail
{
    use RetriesDelivery;

    /** @param mixed $notifiable */
    public function toMail($notifiable): MailMessage
    {
        return PlatformMailMessage::make('verify_email')
            ->subject('Confirmez votre adresse e-mail — NABA RESTO')
            ->greeting('Bonjour,')
            ->line('Merci de votre inscription sur NABA RESTO. Confirmez votre adresse e-mail pour sécuriser votre compte.')
            ->action('Confirmer mon adresse e-mail', $this->verificationUrl($notifiable))
            ->line('Ce lien expire dans '.config('auth.verification.expire', 60).' minutes.')
            ->line("Si vous n'avez pas créé de compte, ignorez ce message.");
    }
}
