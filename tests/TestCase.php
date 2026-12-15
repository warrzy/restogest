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

        // Les tests HTTP ne dépendent pas du build Vite (manifest absent en CI backend).
        $this->withoutVite();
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

        // Accepte « *_test » et ses copies créées par les tests parallèles (« *_test_test_N »).
        if ($database !== ':memory:' && preg_match('/_test(_test_\d+)?$/', $database) !== 1) {
            throw new RuntimeException(
                "Tests interrompus : la base « {$database} » n'est pas une base de test (suffixe _test attendu)."
            );
        }
    }
}
