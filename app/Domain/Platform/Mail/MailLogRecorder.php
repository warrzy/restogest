<?php

declare(strict_types=1);

namespace App\Domain\Platform\Mail;

use App\Domain\Platform\Models\MailLog;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

/**
 * Journal des e-mails transactionnels : destinataires, sujet, modèle, statut.
 * Le contenu des messages n'est jamais stocké.
 */
final class MailLogRecorder
{
    private const string HEADER = 'X-Naba-Log-Id';

    public function sending(MessageSending $event): void
    {
        try {
            $message = $event->message;
            $key = (string) Str::uuid();
            $message->getHeaders()->addTextHeader(self::HEADER, $key);
            $mailer = (string) ($event->data['mailer'] ?? config('mail.default'));
            MailLog::query()->create([
                'message_key' => $key,
                'mailer' => $mailer,
                'to' => mb_substr(implode(', ', array_map(fn (Address $a): string => $a->getAddress(), $message->getTo())), 0, 500),
                'subject' => mb_substr((string) $message->getSubject(), 0, 255),
                'template' => $message->getHeaders()->get('X-Naba-Template')?->getBodyAsString(),
                'status' => 'sending',
                'sandbox' => in_array(config("mail.mailers.{$mailer}.transport"), ['devbox', 'array', 'log'], true),
                'attempts' => 1,
            ]);
        } catch (Throwable) {
            // Le journal ne doit jamais empêcher un envoi.
        }
    }

    public function sent(MessageSent $event): void
    {
        try {
            $original = $event->sent->getOriginalMessage();
            $key = $original instanceof Email ? $original->getHeaders()->get(self::HEADER)?->getBodyAsString() : null;
            if ($key !== null) {
                MailLog::query()->where('message_key', $key)->update(['status' => 'sent', 'sent_at' => now()]);
            }
        } catch (Throwable) {
        }
    }

    public function failed(JobFailed $event): void
    {
        try {
            $payload = $event->job->payload();
            $name = (string) ($payload['displayName'] ?? '');
            if (! str_contains($name, 'Notification') && $name !== SendQueuedNotifications::class) {
                return;
            }
            MailLog::query()->create([
                'mailer' => (string) config('mail.default'),
                'to' => '—',
                'subject' => class_basename($name),
                'status' => 'failed',
                'error' => PlatformMailConfigurator::explain($event->exception->getMessage()),
                'attempts' => $event->job->attempts(),
            ]);
        } catch (Throwable) {
        }
    }
}
