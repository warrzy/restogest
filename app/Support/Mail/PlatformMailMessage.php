<?php

declare(strict_types=1);

namespace App\Support\Mail;

use Illuminate\Notifications\Messages\MailMessage;
use Symfony\Component\Mime\Email;

/** Message aux couleurs NABA RESTO, marqué avec le nom de son modèle (journal des envois). */
final class PlatformMailMessage
{
    public static function make(string $template): MailMessage
    {
        return (new MailMessage)
            ->salutation("L'équipe NABA RESTO")
            ->withSymfonyMessage(fn (Email $email) => $email->getHeaders()->addTextHeader('X-Naba-Template', $template));
    }
}
