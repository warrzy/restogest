<?php

declare(strict_types=1);

arch('aucune fonction de débogage ne subsiste dans le code applicatif')
    ->expect(['dd', 'dump', 'ddd', 'ray', 'var_dump', 'print_r', 'die', 'exit'])
    ->not->toBeUsed();

arch('le code applicatif déclare des types stricts')
    ->expect('App')
    ->toUseStrictTypes();

arch('les contrôleurs portent le suffixe Controller')
    ->expect('App\Http\Controllers')
    ->classes()
    ->toHaveSuffix('Controller')
    ->ignoring('App\Http\Controllers\Controller');

arch('les classes de support ne dépendent pas de la couche HTTP')
    ->expect('App\Support')
    ->not->toUse('App\Http');
