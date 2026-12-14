<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->guardAgainstNonTestDatabase();
    }

    /**
     * Garde-fou : les tests (RefreshDatabase notamment) ne doivent jamais
     * s'exécuter contre une base qui pourrait contenir des données réelles.
     */
    private function guardAgainstNonTestDatabase(): void
    {
        /** @var string $connection */
        $connection = config('database.default');
        $database = (string) config("database.connections.{$connection}.database");

        if ($database !== ':memory:' && ! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Tests interrompus : la base « {$database} » n'est pas une base de test (suffixe _test attendu)."
            );
        }
    }
}
