<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Quatre offres de démonstration, modifiables depuis le super admin.
 * Aucun tarif n'est fixé (prix null = « tarif à définir ») : la grille
 * commerciale relève d'une décision de l'éditeur.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $plans = [
            ['decouverte', 'Découverte', 'Pour un petit maquis ou un bar qui démarre.', 14, 1, 3, 1, 100, 500,
                ['pos', 'tables', 'qr_menu']],
            ['essentiel', 'Essentiel', 'Pour un restaurant avec salle, cuisine et équipe.', 14, 1, 10, 2, 500, 2048,
                ['pos', 'tables', 'qr_menu', 'kitchen_display', 'reports', 'offline_mode']],
            ['professionnel', 'Professionnel', 'Pour plusieurs établissements, avec stocks et intégrations.', 14, 5, 30, 10, 5000, 10240,
                ['pos', 'tables', 'qr_menu', 'kitchen_display', 'reports', 'offline_mode', 'multi_establishment', 'stock',
                    'purchasing', 'reservations', 'accounting_export', 'integrations_ecosystem', 'integrations_payments']],
            ['entreprise', 'Entreprise', 'Pour les groupes : limites sur mesure, API et support prioritaire.', 14, null, null, null, null, null,
                ['pos', 'tables', 'qr_menu', 'kitchen_display', 'reports', 'offline_mode', 'multi_establishment', 'stock',
                    'purchasing', 'reservations', 'accounting_export', 'integrations_ecosystem', 'integrations_payments',
                    'api_access', 'priority_support']],
        ];

        foreach ($plans as $i => [$code, $name, $description, $trial, $est, $users, $registers, $products, $storage, $features]) {
            if (DB::table('plans')->where('code', $code)->exists()) {
                continue;
            }
            DB::table('plans')->insert([
                'ulid' => (string) Str::ulid(),
                'code' => $code,
                'name' => $name,
                'description' => $description,
                'price_monthly_minor' => null,
                'price_yearly_minor' => null,
                'currency' => 'XOF',
                'trial_days' => $trial,
                'max_establishments' => $est,
                'max_users' => $users,
                'max_registers' => $registers,
                'max_products' => $products,
                'storage_mb' => $storage,
                'features' => json_encode($features, JSON_THROW_ON_ERROR),
                'is_active' => true,
                'is_public' => true,
                'sort_order' => ($i + 1) * 10,
                'version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('plans')->whereIn('code', ['decouverte', 'essentiel', 'professionnel', 'entreprise'])
            ->whereNotExists(fn ($q) => $q->from('subscriptions')->whereColumn('subscriptions.plan_id', 'plans.id'))
            ->delete();
    }
};
