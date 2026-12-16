<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Billing\Actions\StartDefaultSubscription;
use App\Domain\Identity\Enums\RoleKey;
use App\Domain\Identity\Models\Membership;
use App\Domain\Identity\Models\Role;
use App\Domain\Tenancy\Enums\EstablishmentType;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\Models\OpeningHour;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Données de démonstration — DÉVELOPPEMENT ET TESTS UNIQUEMENT.
 *
 *   php artisan db:seed --class=DemoSeeder
 *
 * Les mots de passe sont générés aléatoirement à chaque exécution et écrits
 * dans storage/app/private/demo-credentials.json (non versionné ; nom
 * configurable par DEMO_CREDENTIALS_FILE).
 * Adresses en .test (domaine réservé, aucun e-mail réel).
 */
final class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Le seeder de démonstration est interdit en production.');
        }

        $credentials = DB::transaction(function (): array {
            $saveurs = $this->organization('Groupe Saveurs', 'Saveurs SARL', 'Ouagadougou');
            [$ouaga, $koulouba, $bobo] = [
                $this->establishment($saveurs, 'Saveurs Ouaga 2000', EstablishmentType::Restaurant, 'Ouagadougou'),
                $this->establishment($saveurs, 'Saveurs Koulouba', EstablishmentType::Maquis, 'Ouagadougou'),
                $this->establishment($saveurs, 'Saveurs Bobo-Dioulasso', EstablishmentType::Grill, 'Bobo-Dioulasso'),
            ];
            $baobab = $this->organization('Le Baobab', null, 'Ouagadougou');
            [$centre, $zogona] = [
                $this->establishment($baobab, 'Le Baobab Centre', EstablishmentType::Cafe, 'Ouagadougou'),
                $this->establishment($baobab, 'Le Baobab Zogona', EstablishmentType::Bar, 'Ouagadougou'),
            ];

            $accounts = [];
            $add = function (string $key, string $first, string $last, array $roles, ?string $label = null) use (&$accounts): void {
                $password = Str::password(14, symbols: false);
                $user = User::query()->firstOrNew(['email' => "{$key}@restogest.test"]);
                $user->fill(['first_name' => $first, 'last_name' => $last, 'phone' => '+22670'.random_int(100000, 999999), 'password' => $password]);
                $user->email_verified_at = now();
                $user->save();

                $descriptions = [];
                foreach ($roles as [$organization, $role, $establishments]) {
                    $membership = Membership::query()->updateOrCreate(
                        ['organization_id' => $organization->id, 'user_id' => $user->id],
                        ['role_id' => Role::byKey($role)->id, 'all_establishments' => $role->scope() === 'organization', 'deactivated_at' => null],
                    );
                    $membership->syncEstablishments(array_values(array_map(fn (Establishment $e): int => $e->id, $establishments)));
                    $descriptions[] = "{$role->label()} — {$organization->name}".($establishments === [] ? '' : ' ('.implode(', ', array_map(fn ($e) => $e->name, $establishments)).')');
                }
                $accounts[] = ['email' => $user->email, 'password' => $password, 'name' => $user->name, 'roles' => $label !== null ? [$label] : $descriptions];
            };

            $add('proprietaire', 'Aminata', 'Ouédraogo', [[$saveurs, RoleKey::Owner, []]]);
            $add('admin', 'Ibrahim', 'Sawadogo', [[$saveurs, RoleKey::OrganizationAdmin, []]]);
            $add('gerant.ouaga', 'Fatou', 'Kaboré', [[$saveurs, RoleKey::EstablishmentManager, [$ouaga]]]);
            $add('caissier.koulouba', 'Moussa', 'Zongo', [[$saveurs, RoleKey::Cashier, [$koulouba]]]);
            $add('comptable', 'Salif', 'Compaoré', [[$saveurs, RoleKey::Accountant, []]]);
            $add('cuisinier.bobo', 'Awa', 'Traoré', [[$saveurs, RoleKey::Cook, [$bobo]]]);
            $add('proprietaire.baobab', 'Rasmané', 'Ouattara', [[$baobab, RoleKey::Owner, []]]);
            $add('multi', 'Kadi', 'Diallo', [
                [$saveurs, RoleKey::EstablishmentManager, [$koulouba, $bobo]],
                [$baobab, RoleKey::Waiter, [$zogona]],
            ]);
            unset($centre);

            // Administrateur de la plateforme (double authentification activée à la première connexion).
            $add('plateforme', 'Awa', 'Kaboré', [], 'Administrateur de la plateforme (super admin)');
            User::query()->where('email', 'plateforme@restogest.test')->update(['is_platform_admin' => true]);

            // Abonnements d'essai sur l'offre par défaut des paramètres.
            foreach ([$saveurs, $baobab] as $organization) {
                app(StartDefaultSubscription::class)->handle($organization);
            }

            return $accounts;
        });

        $path = storage_path('app/private/'.basename((string) config('restogest.demo_credentials_file')));
        File::ensureDirectoryExists(dirname($path));
        File::put($path, (string) json_encode($credentials, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        @chmod($path, 0600);

        $this->command?->info('Comptes de démonstration (mots de passe dans '.$path.') :');
        $this->command?->table(['E-mail', 'Rôles'], array_map(fn (array $a): array => [$a['email'], implode(' ; ', $a['roles'])], $credentials));
    }

    private function organization(string $name, ?string $legal, string $city): Organization
    {
        $organization = Organization::query()->firstOrNew(['name' => $name]);
        $organization->fill([
            'legal_name' => $legal, 'country_code' => 'BF', 'city' => $city, 'address' => 'Avenue de la Nation',
            'phone' => '+22625300000', 'email' => Str::slug($name).'@restogest.test',
            'default_currency' => 'XOF', 'default_timezone' => 'Africa/Ouagadougou', 'default_locale' => 'fr',
        ])->save();

        return $organization;
    }

    private function establishment(Organization $organization, string $name, EstablishmentType $type, string $city): Establishment
    {
        $establishment = Establishment::query()->firstOrNew(['organization_id' => $organization->id, 'name' => $name]);
        $establishment->organization_id = $organization->id;
        $establishment->fill([
            'type' => $type, 'address' => 'Secteur 1', 'city' => $city, 'country_code' => 'BF', 'currency' => 'XOF',
            'timezone' => 'Africa/Ouagadougou', 'locale' => 'fr', 'offers_dine_in' => true, 'offers_takeaway' => true,
        ])->save();

        if (! $establishment->openingHours()->exists()) {
            foreach (range(1, 7) as $day) {
                $hour = new OpeningHour(['weekday' => $day, 'opens_at' => '10:00', 'closes_at' => '23:00']);
                $hour->organization_id = $organization->id;
                $hour->establishment_id = $establishment->id;
                $hour->save();
            }
        }

        return $establishment;
    }
}
