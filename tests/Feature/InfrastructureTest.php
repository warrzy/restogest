<?php

declare(strict_types=1);

use App\Support\Health\SystemHealth;
use Illuminate\Redis\RedisManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;

it('utilise PostgreSQL comme base de données', function (): void {
    expect(DB::connection()->getDriverName())->toBe('pgsql');

    $version = DB::selectOne('show server_version');
    expect($version)->not->toBeNull();
});

it('a appliqué les migrations', function (): void {
    expect(Schema::hasTable('users'))->toBeTrue()
        ->and(Schema::hasTable('migrations'))->toBeTrue();
});

it('lit et écrit dans Redis', function (): void {
    Redis::set('restogest:test:ping', 'pong');

    expect(Redis::get('restogest:test:ping'))->toBe('pong');

    Redis::del('restogest:test:ping');
});

it('expose un point de santé JSON sans détail sensible', function (): void {
    $this->getJson('/health')
        ->assertOk()
        ->assertExactJson([
            'status' => 'ok',
            'services' => ['database' => 'ok', 'redis' => 'ok'],
        ]);
});

it('signale un service indisponible avec un code 503', function (): void {
    $redis = Mockery::mock(RedisManager::class);
    $redis->shouldReceive('connection->command')->andThrow(new RuntimeException('connexion refusée'));
    $this->app->instance(SystemHealth::class, new SystemHealth($this->app->make('db'), $redis));

    $this->getJson('/health')
        ->assertStatus(503)
        ->assertJsonPath('status', 'degraded')
        ->assertJsonPath('services.redis', 'down')
        ->assertJsonPath('services.database', 'ok')
        ->assertDontSee('connexion refusée');
});
