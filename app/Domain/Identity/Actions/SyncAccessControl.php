<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\RoleKey;
use Illuminate\Support\Facades\DB;

/**
 * Synchronise les tables roles / permissions / role_permissions avec les
 * énumérations. Idempotent : n'efface jamais un rôle utilisé.
 */
final class SyncAccessControl
{
    public function handle(): void
    {
        DB::transaction(function (): void {
            $now = now();

            foreach (Permission::cases() as $permission) {
                DB::table('permissions')->updateOrInsert(
                    ['key' => $permission->value],
                    ['group' => $permission->group(), 'label' => $permission->label(), 'updated_at' => $now, 'created_at' => $now],
                );
            }

            /** @var array<string, int> $permissionIds */
            $permissionIds = DB::table('permissions')->pluck('id', 'key')->all();

            foreach (RoleKey::cases() as $role) {
                DB::table('roles')->updateOrInsert(
                    ['key' => $role->value],
                    [
                        'name' => $role->label(),
                        'description' => $role->description(),
                        'scope' => $role->scope(),
                        'rank' => $role->rank(),
                        'is_system' => true,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ],
                );
                $roleId = (int) DB::table('roles')->where('key', $role->value)->value('id');

                DB::table('role_permissions')->where('role_id', $roleId)->delete();
                DB::table('role_permissions')->insert(array_map(
                    fn (Permission $p): array => ['role_id' => $roleId, 'permission_id' => $permissionIds[$p->value]],
                    $role->permissions(),
                ));
            }
        });
    }
}
