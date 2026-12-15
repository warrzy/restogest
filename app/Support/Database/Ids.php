<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Support\Collection;

final class Ids
{
    /**
     * Convertit un résultat de pluck() en liste d'entiers.
     *
     * @param  Collection<array-key, mixed>  $values
     * @return list<int>
     */
    public static function list(Collection $values): array
    {
        return array_values(array_map(fn (mixed $id): int => (int) $id, $values->all()));
    }
}
