<?php

declare(strict_types=1);

return [
    /*
    | Limite des formulaires d'authentification (requêtes par minute et par IP).
    | Relevée uniquement pour les tests navigateur parallèles (même IP).
    | La limite par compte (5 tentatives de connexion) reste toujours active.
    */
    'auth_rate_limit' => (int) env('RESTOGEST_AUTH_RATE_LIMIT', 10),

    // Fichier (dans storage/app/private) où DemoSeeder écrit les accès générés.
    'demo_credentials_file' => env('DEMO_CREDENTIALS_FILE', 'demo-credentials.json'),
];
