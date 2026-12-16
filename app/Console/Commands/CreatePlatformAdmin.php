<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Audit\Actions\RecordAudit;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Initialise (ou promeut) un administrateur de la plateforme. Interactif :
 * aucun identifiant n'est codé en dur ni passé en argument de ligne de commande
 * (il resterait dans l'historique du shell).
 */
final class CreatePlatformAdmin extends Command
{
    protected $signature = 'naba:platform-admin
        {--email= : Adresse e-mail (demandée si absente)}
        {--generate-password : Générer un mot de passe robuste affiché une seule fois}
        {--force : Autoriser l\'exécution en production}';

    protected $description = 'Crée ou promeut un administrateur de la plateforme NABA RESTO (double authentification obligatoire à la première connexion).';

    public function handle(RecordAudit $audit): int
    {
        if ($this->laravel->environment('production') && ! $this->option('force')) {
            $this->error('Production : relancez avec --force après vérification.');

            return self::FAILURE;
        }

        $email = Str::lower(trim((string) ($this->option('email') ?: $this->ask('Adresse e-mail'))));
        if (Validator::make(['email' => $email], ['email' => ['required', 'email:rfc', 'max:255']])->fails()) {
            $this->error('Adresse e-mail invalide.');

            return self::FAILURE;
        }

        $existing = User::query()->whereRaw('lower(email) = ?', [$email])->first();
        if ($existing !== null) {
            if ($existing->is_platform_admin) {
                $this->info('Ce compte est déjà administrateur de la plateforme.');

                return self::SUCCESS;
            }
            if (! $this->confirm("Le compte {$email} existe. Le promouvoir administrateur de la plateforme ?", false)) {
                return self::FAILURE;
            }
            $existing->forceFill(['is_platform_admin' => true])->save();
            $audit->handle('platform.admin_granted', null, null, $existing, ['via' => 'console']);
            $this->info('Compte promu. La double authentification sera demandée à la prochaine connexion.');

            return self::SUCCESS;
        }

        $firstName = trim((string) $this->ask('Prénom'));
        $lastName = trim((string) $this->ask('Nom'));
        if ($this->option('generate-password')) {
            $password = Str::password(20);
            $generated = true;
        } else {
            $password = (string) $this->secret('Mot de passe (12 caractères minimum)');
            $generated = false;
            if ($password !== (string) $this->secret('Confirmation du mot de passe')) {
                $this->error('Les mots de passe ne correspondent pas.');

                return self::FAILURE;
            }
        }
        $validator = Validator::make(
            ['first_name' => $firstName, 'last_name' => $lastName, 'password' => $password],
            ['first_name' => ['required', 'max:100'], 'last_name' => ['required', 'max:100'], 'password' => ['required', Password::min(12)->letters()->numbers()->mixedCase()]],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($email, $firstName, $lastName, $password, $audit): User {
            $user = new User(['email' => $email, 'first_name' => $firstName, 'last_name' => $lastName, 'password' => $password]);
            $user->forceFill(['is_platform_admin' => true, 'email_verified_at' => now()])->save();
            $audit->handle('platform.admin_created', null, null, $user, ['via' => 'console']);

            return $user;
        });

        $this->info("Administrateur créé : {$user->email}");
        if ($generated) {
            $this->warn('Mot de passe (affiché une seule fois, à conserver dans un gestionnaire) :');
            $this->line($password);
        }
        $this->line('À la première connexion, l\'activation de la double authentification est obligatoire.');

        return self::SUCCESS;
    }
}
