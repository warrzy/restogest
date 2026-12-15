<?php

declare(strict_types=1);

use App\Domain\Identity\Models\Membership;
use App\Domain\Tenancy\Models\Organization;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\File;

it('crée les deux organisations de démonstration et un utilisateur multi-organisations, de façon idempotente', function (): void {
    config(['restogest.demo_credentials_file' => 'demo-credentials-pest.json']);
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(Organization::query()->pluck('name')->sort()->values()->all())->toBe(['Groupe Saveurs', 'Le Baobab'])
        ->and(Organization::query()->where('name', 'Groupe Saveurs')->first()?->establishments()->count())->toBe(3)
        ->and(Membership::query()->whereHas('user', fn ($q) => $q->where('email', 'multi@restogest.test'))->count())->toBe(2);

    $path = storage_path('app/private/demo-credentials-pest.json');
    $accounts = json_decode((string) File::get($path), true);
    expect($accounts)->toHaveCount(8)
        ->and($accounts[0]['password'])->toHaveLength(14);
    File::delete($path);
});

it('refuse de s’exécuter en production', function (): void {
    $previous = app()['env'];
    app()['env'] = 'production';

    try {
        expect(fn () => app(DemoSeeder::class)->run())->toThrow(RuntimeException::class, 'interdit en production');
    } finally {
        app()['env'] = $previous;
    }
    expect(Organization::query()->count())->toBe(0);
});
