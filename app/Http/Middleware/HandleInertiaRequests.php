<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    /**
     * Vue racine chargée lors de la première visite.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Props partagées avec toutes les pages (typées dans resources/js/types/global.d.ts).
     *
     * Ne jamais partager ici de données sensibles ou dépendantes d'un tenant
     * sans contrôle d'autorisation explicite.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name'),
                'locale' => app()->getLocale(),
                'version' => config('app.version'),
            ],
        ];
    }
}
