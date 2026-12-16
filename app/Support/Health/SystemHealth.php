<?php

declare(strict_types=1);

namespace App\Support\Health;

use Illuminate\Database\DatabaseManager;
use Illuminate\Redis\RedisManager;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Vérifie la disponibilité des services techniques (PostgreSQL, Redis).
 *
 * Les messages d'erreur détaillés sont journalisés côté serveur et ne sont
 * jamais exposés au client.
 */
final readonly class SystemHealth
{
    public function __construct(
        private DatabaseManager $database,
        private RedisManager $redis,
    ) {}

    /**
     * @return array{healthy: bool, checks: list<array{key: string, label: string, healthy: bool}>}
     */
    public function report(): array
    {
        $checks = [
            $this->check('database', 'Base de données', fn (): bool => $this->database->connection()->select('select 1 as ok') !== []),
            $this->check('redis', 'Cache et files (Redis)', fn (): bool => $this->pingRedis()),
        ];

        return [
            'healthy' => ! in_array(false, array_column($checks, 'healthy'), true),
            'checks' => $checks,
        ];
    }

    /**
     * Détails techniques réservés à l'administration de la plateforme.
     *
     * @return array{report: array{healthy: bool, checks: list<array{key: string, label: string, healthy: bool}>}, queue: array{connection: string, pending: int|null, failed: int}, runtime: array<string, string>}
     */
    public function details(): array
    {
        $connection = (string) config('queue.default');
        $pending = null;
        try {
            $pending = app('queue')->connection($connection)->size();
        } catch (Throwable $e) {
            Log::warning('Taille de file indisponible', ['error' => $e->getMessage()]);
        }
        $failed = 0;
        try {
            $failed = (int) $this->database->connection()->table('failed_jobs')->count();
        } catch (Throwable) {
        }
        $pgVersion = 'inconnue';
        try {
            $row = $this->database->connection()->selectOne('show server_version');
            $pgVersion = is_object($row) ? (string) ($row->server_version ?? 'inconnue') : 'inconnue';
        } catch (Throwable) {
        }

        return [
            'report' => $this->report(),
            'queue' => ['connection' => $connection, 'pending' => $pending, 'failed' => $failed],
            'runtime' => [
                'Application' => (string) config('app.version', 'dev'),
                'Environnement' => (string) app()->environment(),
                'PHP' => PHP_VERSION,
                'Laravel' => app()->version(),
                'PostgreSQL' => $pgVersion,
                'Cache' => (string) config('cache.default'),
                'Sessions' => (string) config('session.driver'),
            ],
        ];
    }

    private function pingRedis(): bool
    {
        $response = $this->redis->connection()->command('ping');

        return $response === true || (is_string($response) && strtoupper(ltrim($response, '+')) === 'PONG');
    }

    /**
     * @param  callable(): bool  $probe
     * @return array{key: string, label: string, healthy: bool}
     */
    private function check(string $key, string $label, callable $probe): array
    {
        try {
            $healthy = $probe();
        } catch (Throwable $exception) {
            Log::warning('Vérification de santé en échec', ['service' => $key, 'error' => $exception->getMessage()]);
            $healthy = false;
        }

        return ['key' => $key, 'label' => $label, 'healthy' => $healthy];
    }
}
