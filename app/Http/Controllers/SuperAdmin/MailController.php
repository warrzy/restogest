<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Billing\Models\Subscription;
use App\Domain\Billing\Notifications\SubscriptionStatusNotification;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Notifications\InvitationNotification;
use App\Domain\Identity\Notifications\ResetPasswordNotification;
use App\Domain\Identity\Notifications\VerifyEmailNotification;
use App\Domain\Platform\Mail\PlatformMailConfigurator;
use App\Domain\Platform\Models\MailLog;
use App\Domain\Platform\Notifications\OrganizationStatusNotification;
use App\Domain\Platform\Notifications\WelcomeNotification;
use App\Domain\Platform\Settings\PlatformSettings;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Mail\PlatformMailMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class MailController extends Controller
{
    public const array TEMPLATES = [
        'welcome' => 'Bienvenue',
        'verify_email' => 'Vérification d\'adresse',
        'reset_password' => 'Réinitialisation du mot de passe',
        'invitation' => 'Invitation collaborateur',
        'subscription_activated' => 'Activation d\'abonnement',
        'trial_ending' => 'Fin prochaine de période d\'essai',
        'subscription_renewed' => 'Confirmation de renouvellement',
        'organization_suspended' => 'Suspension',
        'organization_reactivated' => 'Réactivation',
    ];

    public function __construct(private readonly PlatformSettings $settings, private readonly PlatformMailConfigurator $configurator) {}

    public function index(Request $request): Response
    {
        $status = $request->query('statut');

        return Inertia::render('super-admin/mail/Index', [
            'smtp' => [...$this->settings->group('smtp'), 'password_set' => $this->settings->hasSecret('smtp', 'password')],
            'configured' => $this->configurator->isConfigured(),
            'templates' => array_map(fn (string $k, string $l): array => ['key' => $k, 'label' => $l], array_keys(self::TEMPLATES), self::TEMPLATES),
            'logs' => MailLog::query()->when(is_string($status) && $status !== '', fn ($q) => $q->where('status', $status))
                ->latest('id')->paginate(20)->withQueryString()->through(fn (MailLog $l): array => [
                    'id' => $l->id, 'to' => $l->to, 'subject' => $l->subject, 'template' => $l->template !== null ? (self::TEMPLATES[$l->template] ?? $l->template) : null,
                    'status' => $l->status, 'sandbox' => $l->sandbox, 'error' => $l->error, 'attempts' => $l->attempts, 'at' => $l->created_at->toIso8601String(),
                ]),
            'queue' => [
                'connection' => (string) config('queue.default'),
                'failed' => DB::table('failed_jobs')->latest('id')->limit(20)->get(['id', 'uuid', 'queue', 'failed_at', 'exception'])
                    ->map(fn ($j): array => ['uuid' => (string) $j->uuid, 'queue' => (string) $j->queue, 'failed_at' => (string) $j->failed_at,
                        'error' => PlatformMailConfigurator::explain(strtok((string) $j->exception, "\n") ?: '')])->all(),
            ],
            'filters' => ['statut' => $status],
        ]);
    }

    public function update(Request $request, RecordAudit $audit): RedirectResponse
    {
        $data = $request->validate([
            'host' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9.-]+$/'],
            'port' => ['required', 'integer', Rule::in([25, 465, 587, 2525])],
            'encryption' => ['required', Rule::in(['ssl', 'tls'])],
            'username' => ['nullable', 'email:rfc', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'clear_password' => ['boolean'],
            'from_address' => ['nullable', 'email:rfc', 'max:255'],
            'from_name' => ['required', 'string', 'max:100'],
            'reply_to' => ['nullable', 'email:rfc', 'max:255'],
            'sandbox' => ['required', 'boolean'],
        ]);
        $secret = ($data['clear_password'] ?? false) ? '' : (($data['password'] ?? '') !== '' ? (string) $data['password'] : null);
        unset($data['password'], $data['clear_password']);
        $this->settings->update('smtp', $data, $request->user(), ['password' => $secret]);
        $audit->handle('platform.smtp_updated', $request->user(), null, null, ['sandbox' => $data['sandbox'], 'host' => $data['host'], 'password_changed' => $secret !== null]);

        return back()->with('success', 'Configuration SMTP enregistrée. Le mot de passe est chiffré et n\'est jamais réaffiché.');
    }

    public function testConnection(Request $request, RecordAudit $audit): RedirectResponse
    {
        $result = $this->configurator->testConnection();
        $audit->handle('platform.smtp_tested', $request->user(), null, null, ['kind' => 'connection', 'ok' => $result['ok']]);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /** Envoi de test : capturé (aucun envoi externe) tant que le mode sandbox est actif. */
    public function testSend(Request $request, RecordAudit $audit): RedirectResponse
    {
        $data = $request->validate(['to' => ['required', 'email:rfc', 'max:255']]);
        $this->configurator->apply();
        $sandbox = $this->configurator->sandbox();
        Notification::route('mail', $data['to'])->notifyNow(new class extends \Illuminate\Notifications\Notification
        {
            /** @return list<string> */
            public function via(object $notifiable): array
            {
                return ['mail'];
            }

            public function toMail(object $notifiable): MailMessage
            {
                return PlatformMailMessage::make('test')->subject('Test d\'envoi — NABA RESTO')->greeting('Bonjour,')
                    ->line('Ce message confirme que la configuration des e-mails de NABA RESTO fonctionne.');
            }
        });
        $audit->handle('platform.smtp_tested', $request->user(), null, null, ['kind' => 'send', 'sandbox' => $sandbox]);

        return back()->with('success', $sandbox
            ? 'Envoi simulé : le message a été capturé en sandbox et figure dans l\'historique. Aucun e-mail n\'est parti.'
            : "Message de test envoyé à {$data['to']}.");
    }

    public function retry(Request $request, string $uuid): RedirectResponse
    {
        abort_unless(DB::table('failed_jobs')->where('uuid', $uuid)->exists(), 404);
        Artisan::call('queue:retry', ['id' => [$uuid]]);

        return back()->with('success', 'Envoi remis en file d\'attente.');
    }

    /** Aperçu HTML d'un modèle, avec des données fictives clairement identifiées. */
    public function preview(Request $request, string $template): HttpResponse
    {
        abort_unless(isset(self::TEMPLATES[$template]), 404);
        $user = new User(['first_name' => 'Aminata', 'last_name' => 'Exemple', 'email' => 'exemple@exemple.test']);
        $user->forceFill(['id' => 0, 'ulid' => '01EXEMPLE']);
        $organization = new Organization(['name' => 'Restaurant Exemple']);
        $subscription = new Subscription([
            'terms' => ['plan_name' => 'Professionnel', 'plan_code' => 'professionnel', 'plan_version' => 1, 'currency' => 'XOF', 'limits' => [], 'features' => []],
            'trial_ends_at' => now()->addDays(3), 'current_period_end' => now()->addMonth(),
        ]);
        $subscription->setRelation('organization', $organization);

        $message = match ($template) {
            'welcome' => (new WelcomeNotification('Restaurant Exemple'))->toMail($user),
            'verify_email' => (new VerifyEmailNotification)->toMail($user),
            'reset_password' => (new ResetPasswordNotification('exemple'))->toMail($user),
            'invitation' => (new InvitationNotification($this->exampleInvitation($organization), 'exemple'))->toMail($user),
            'subscription_activated' => (new SubscriptionStatusNotification($subscription, 'activated'))->toMail($user),
            'trial_ending' => (new SubscriptionStatusNotification($subscription, 'trial_ending'))->toMail($user),
            'subscription_renewed' => (new SubscriptionStatusNotification($subscription, 'renewed'))->toMail($user),
            'organization_suspended' => (new OrganizationStatusNotification($organization, 'suspended', ['reason' => 'exemple de motif']))->toMail($user),
            default => (new OrganizationStatusNotification($organization, 'reactivated'))->toMail($user),
        };
        unset($request);

        return response((string) $message->render())->header('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; img-src data:");
    }

    private function exampleInvitation(Organization $organization): Invitation
    {
        $invitation = new Invitation(['email' => 'exemple@exemple.test']);
        $invitation->forceFill(['expires_at' => now()->addDays(7)]);
        $invitation->setRelation('organization', $organization);
        $invitation->setRelation('role', (new Role)->forceFill(['name' => 'Serveur']));
        $invitation->setRelation('inviter', (new User)->forceFill(['name' => 'Moussa Exemple']));

        return $invitation;
    }
}
