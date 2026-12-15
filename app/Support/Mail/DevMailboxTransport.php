<?php

declare(strict_types=1);

namespace App\Support\Mail;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\MessageConverter;

/**
 * Transport de développement : enregistre chaque message en JSON dans
 * storage/app/devbox au lieu de l'envoyer. Refuse de fonctionner en production.
 * Consultation : /_dev/mailbox (environnements local et testing uniquement).
 */
final class DevMailboxTransport extends AbstractTransport
{
    public static function directory(): string
    {
        return storage_path('app/devbox');
    }

    protected function doSend(SentMessage $message): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Le transport devbox est interdit en production.');
        }

        $original = $message->getOriginalMessage();
        if (! $original instanceof Message) {
            throw new RuntimeException('Message non pris en charge par le transport devbox.');
        }
        $email = MessageConverter::toEmail($original);
        $recipients = array_map(fn (Address $a): string => strtolower($a->getAddress()), $email->getTo());

        // Tolérant aux envois concurrents (plusieurs processus créant le dossier).
        $directory = self::directory();
        if (! is_dir($directory) && ! @mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new RuntimeException("Impossible de créer {$directory}.");
        }
        $id = now()->format('YmdHisv').'-'.Str::lower(Str::random(6));

        File::put(self::directory()."/{$id}.json", (string) json_encode([
            'id' => $id,
            'to' => $recipients,
            'subject' => (string) $email->getSubject(),
            'html' => (string) $email->getHtmlBody(),
            'text' => (string) $email->getTextBody(),
            'links' => self::extractLinks($email),
            'sent_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** @return list<string> */
    private static function extractLinks(Email $email): array
    {
        preg_match_all('/href="([^"]+)"/', (string) $email->getHtmlBody(), $matches);

        return array_values(array_unique(array_map(
            fn (string $url): string => html_entity_decode($url),
            array_filter($matches[1], fn (string $url): bool => str_starts_with($url, 'http')),
        )));
    }

    public function __toString(): string
    {
        return 'devbox://local';
    }
}
