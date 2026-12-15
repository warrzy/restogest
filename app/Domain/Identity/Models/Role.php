<?php

declare(strict_types=1);

namespace App\Domain\Identity\Models;

use App\Domain\Identity\Enums\RoleKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string|null $description
 * @property string $scope
 * @property int $rank
 */
final class Role extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['rank' => 'integer'];
    }

    public static function byKey(RoleKey $key): self
    {
        return self::query()->where('key', $key->value)->firstOrFail();
    }

    public function roleKey(): RoleKey
    {
        return RoleKey::from($this->key);
    }

    public function isOrganizationWide(): bool
    {
        return $this->scope === 'organization';
    }

    /**
     * Clés de permission du rôle. Mise en cache par rôle : la matrice est
     * identique pour toutes les organisations (aucune donnée tenant).
     *
     * @return list<string>
     */
    public function permissionKeys(): array
    {
        /** @var list<string> */
        return Cache::remember(
            "access-control:role:{$this->id}:permissions",
            now()->addMinutes(10),
            fn (): array => DB::table('role_permissions')
                ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                ->where('role_permissions.role_id', $this->id)
                ->orderBy('permissions.key')
                ->pluck('permissions.key')
                ->all(),
        );
    }
}
