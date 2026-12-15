<?php

declare(strict_types=1);

use App\Domain\Identity\Actions\SyncAccessControl;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Données de référence : rôles système et permissions.
 * Toute évolution de la matrice passe par une nouvelle migration appelant
 * SyncAccessControl (ou la commande restogest:sync-access-control).
 */
return new class extends Migration
{
    public function up(): void
    {
        (new SyncAccessControl)->handle();
    }

    public function down(): void
    {
        DB::table('role_permissions')->delete();
        DB::table('roles')->delete();
        DB::table('permissions')->delete();
    }
};
