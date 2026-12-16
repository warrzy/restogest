<?php

declare(strict_types=1);

namespace App\Domain\Platform\Mail;

use App\Domain\Platform\Settings\PlatformSettings;
use Illuminate\Contracts\Config\Repository;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Throwable;

/**
 * Applique la configuration SMTP administrée (Hostinger par défaut :
 * smtp.hostinger.com:465, TLS implicite). En sandbox, aucun envoi externe :
 * les messages sont capturés par le transport « devbox ».
 */
final readonly class PlatformMailConfigurator
{
    public function __construct(private PlatformSettings $settings, private Repository $config) {}

    public function sandbox(): bool
    {
        return (bool) $this->settings->get('smtp', 'sandbox', true);
    }

    public function isConfigured(): bool
    {
        $smtp = $this->settings->group('smtp');

        return is_string($smtp['host']) && $smtp['host'] !== ''
            && is_string($smtp['username']) && $smtp['username'] !== ''
            && is_string($smtp['from_address']) && $smtp['from_address'] !== ''
            && $this->settings->hasSecret('smtp', 'password');
    }

    /** Déclare le mailer « platform » et en fait le mailer par défaut si la configuration est complète. */
    public function apply(): void
    {
        $smtp = $this->settings->group('smtp');
        if (is_string($smtp['from_address']) && $smtp['from_address'] !== '') {
            $this->config->set('mail.from', ['address' => $smtp['from_address'], 'name' => $smtp['from_name'] ?: 'NABA RESTO']);
        }
        if (is_string($smtp['reply_to']) && $smtp['reply_to'] !== '') {
            $this->config->set('mail.reply_to', ['address' => $smtp['reply_to'], 'name' => $smtp['from_name'] ?: 'NABA RESTO']);
        }

        if ($this->sandbox()) {
            $this->config->set('mail.mailers.platform', ['transport' => 'devbox']);
            $this->config->set('mail.default', 'platform');

            return;
        }
        if (! $this->isConfigured()) {
            return;
        }
        $this->config->set('mail.mailers.platform', [
            'transport' => 'smtp',
            'scheme' => $smtp['encryption'] === 'ssl' ? 'smtps' : 'smtp',
            'host' => $smtp['host'],
            'port' => (int) $smtp['port'],
            'username' => $smtp['username'],
            'password' => $this->settings->secret('smtp', 'password'),
            'timeout' => 15,
        ]);
        $this->config->set('mail.default', 'platform');
    }

    /**
     * Test de connexion contrôlé : ouverture puis fermeture de la session SMTP,
     * sans envoi. Refusé en sandbox.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(): array
    {
        if ($this->sandbox()) {
            return ['ok' => false, 'message' => 'Mode sandbox actif : désactivez-le pour tester la connexion réelle.'];
        }
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'Configuration incomplète : serveur, identifiant, mot de passe et adresse d\'expédition sont requis.'];
        }
        $smtp = $this->settings->group('smtp');
        try {
            $transport = new EsmtpTransport((string) $smtp['host'], (int) $smtp['port'], $smtp['encryption'] === 'ssl');
            $transport->setUsername((string) $smtp['username']);
            $transport->setPassword((string) $this->settings->secret('smtp', 'password'));
            $stream = $transport->getStream();
            if (method_exists($stream, 'setTimeout')) {
                $stream->setTimeout(10);
            }
            $transport->start();
            $transport->stop();

            return ['ok' => true, 'message' => 'Connexion et authentification réussies.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => self::explain($e->getMessage())];
        }
    }

    public static function explain(string $error): string
    {
        $lower = strtolower($error);

        return match (true) {
            str_contains($lower, '535') || str_contains($lower, 'authentication') => 'Authentification refusée : vérifiez l\'adresse complète et le mot de passe de la boîte.',
            str_contains($lower, 'timed out') || str_contains($lower, 'timeout') => 'Délai dépassé : le serveur ne répond pas (port bloqué ou hôte incorrect).',
            str_contains($lower, 'getaddrinfo') || str_contains($lower, 'resolve') => 'Nom de serveur introuvable : vérifiez l\'hôte SMTP.',
            str_contains($lower, 'ssl') || str_contains($lower, 'tls') || str_contains($lower, 'certificate') => 'Échec de la négociation TLS : vérifiez le port (465 = TLS implicite) et le chiffrement.',
            str_contains($lower, 'connection refused') => 'Connexion refusée par le serveur : vérifiez l\'hôte et le port.',
            default => 'Échec de la connexion SMTP : '.mb_substr($error, 0, 200),
        };
    }
}
