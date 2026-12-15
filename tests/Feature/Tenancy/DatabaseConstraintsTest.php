<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Identity\Models\Role;
use App\Domain\Tenancy\Models\Establishment;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('rend le journal d’audit immuable', function (): void {
    $log = AuditLog::query()->create(['action' => 'test']);
    expect(fn () => DB::table('audit_logs')->where('id', $log->id)->update(['action' => 'modifié']))->toThrow(QueryException::class);
});

it('interdit deux invitations en attente pour la même adresse', function (): void {
    $t = tenant();
    $row = ['organization_id' => $t['organization']->id, 'role_id' => Role::byKey(RoleKey::Cashier)->id, 'expires_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now()];
    DB::table('invitations')->insert([...$row, 'ulid' => strtolower((string) Str::ulid()), 'email' => 'x@example.com', 'token_hash' => str_repeat('a', 64)]);
    expect(fn () => DB::table('invitations')->insert([...$row, 'ulid' => strtolower((string) Str::ulid()), 'email' => 'X@example.com', 'token_hash' => str_repeat('b', 64)]))
        ->toThrow(QueryException::class);
});

it('contrôle les valeurs autorisées en base', function (): void {
    $t = tenant();
    $base = Establishment::query()->toBase()->where('id', $t['establishments'][0]->id);
    expect(fn () => (clone $base)->update(['type' => 'casino']))->toThrow(QueryException::class);
    expect(fn () => (clone $base)->update(['price_display' => 'xx']))->toThrow(QueryException::class);
    expect(fn () => DB::table('opening_hours')->insert([
        'organization_id' => $t['organization']->id, 'establishment_id' => $t['establishments'][0]->id, 'weekday' => 9, 'opens_at' => '08:00', 'closes_at' => '10:00',
    ]))->toThrow(QueryException::class);
});

it('synchronise la matrice rôles × permissions', function (): void {
    expect(Role::query()->count())->toBe(count(RoleKey::cases()))
        ->and(DB::table('permissions')->count())->toBe(count(Permission::cases()))
        ->and(Role::byKey(RoleKey::Owner)->permissionKeys())->toHaveCount(count(Permission::cases()))
        ->and(Role::byKey(RoleKey::OrganizationAdmin)->permissionKeys())->not->toContain('organization.archive')
        ->and(Role::byKey(RoleKey::Cashier)->permissionKeys())->toContain('payment.create')->not->toContain('employee.invite');
});
