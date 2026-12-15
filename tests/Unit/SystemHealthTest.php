<?php

declare(strict_types=1);

use App\Support\Health\SystemHealth;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;
use Illuminate\Redis\Connections\Connection as RedisConnection;
use Illuminate\Redis\RedisManager;

/**
 * @return array{0: DatabaseManager, 1: RedisManager}
 */
function healthDoubles(mixed $selectResult, mixed $pingResult): array
{
    $connection = Mockery::mock(ConnectionInterface::class);
    if ($selectResult instanceof Throwable) {
        $connection->shouldReceive('select')->andThrow($selectResult);
    } else {
        $connection->shouldReceive('select')->andReturn($selectResult);
    }
    $database = Mockery::mock(DatabaseManager::class);
    $database->shouldReceive('connection')->andReturn($connection);

    $redisConnection = Mockery::mock(RedisConnection::class);
    if ($pingResult instanceof Throwable) {
        $redisConnection->shouldReceive('command')->with('ping')->andThrow($pingResult);
    } else {
        $redisConnection->shouldReceive('command')->with('ping')->andReturn($pingResult);
    }
    $redis = Mockery::mock(RedisManager::class);
    $redis->shouldReceive('connection')->andReturn($redisConnection);

    return [$database, $redis];
}

it('est sain quand la base et Redis répondent', function (mixed $pong): void {
    [$database, $redis] = healthDoubles([(object) ['ok' => 1]], $pong);

    $report = (new SystemHealth($database, $redis))->report();

    expect($report['healthy'])->toBeTrue()
        ->and(array_column($report['checks'], 'healthy', 'key'))->toBe(['database' => true, 'redis' => true]);
})->with([
    'phpredis' => [true],
    'predis' => ['PONG'],
    'protocole brut' => ['+PONG'],
]);

it('signale la base indisponible sans propager l’exception', function (): void {
    [$database, $redis] = healthDoubles(new RuntimeException('SQLSTATE[08006] refus'), true);

    $report = (new SystemHealth($database, $redis))->report();

    expect($report['healthy'])->toBeFalse()
        ->and(array_column($report['checks'], 'healthy', 'key'))->toBe(['database' => false, 'redis' => true]);
});

it('considère une réponse Redis inattendue comme une panne', function (): void {
    [$database, $redis] = healthDoubles([(object) ['ok' => 1]], 'LOADING');

    $report = (new SystemHealth($database, $redis))->report();

    expect($report['healthy'])->toBeFalse()
        ->and($report['checks'][1])->toBe(['key' => 'redis', 'label' => 'Cache et files (Redis)', 'healthy' => false]);
});
