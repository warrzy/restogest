<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->ulid('ulid')->nullable()->unique()->after('id');
            $table->string('first_name', 100)->nullable()->after('name');
            $table->string('last_name', 100)->nullable()->after('first_name');
            $table->string('phone', 32)->nullable()->after('email');
            $table->string('avatar_path')->nullable();
            $table->boolean('is_platform_admin')->default(false);
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
        });

        // Les comptes existants reçoivent un identifiant public.
        foreach (DB::table('users')->whereNull('ulid')->pluck('id') as $id) {
            DB::table('users')->where('id', $id)->update(['ulid' => strtolower((string) Str::ulid())]);
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->ulid('ulid')->nullable(false)->change();
        });

        // Unicité de l'e-mail insensible à la casse.
        DB::statement('create unique index users_email_lower_unique on users (lower(email))');
    }

    public function down(): void
    {
        DB::statement('drop index if exists users_email_lower_unique');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'ulid', 'first_name', 'last_name', 'phone', 'avatar_path',
                'is_platform_admin', 'deactivated_at', 'last_login_at',
            ]);
        });
    }
};
