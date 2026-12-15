<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Database\Eloquent\Concerns\HasUlids;

/**
 * Identifiant public (colonne `ulid`) utilisé dans les URL à la place de la
 * clé primaire interne. L'identifiant seul ne donne jamais accès : chaque
 * résolution de route est restreinte au contexte de l'utilisateur.
 */
trait HasPublicUlid
{
    use HasUlids;

    /** @return list<string> */
    public function uniqueIds(): array
    {
        return ['ulid'];
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    public function newUniqueId(): string
    {
        return strtolower((string) parent::newUniqueId());
    }
}
