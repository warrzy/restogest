<?php

declare(strict_types=1);

namespace App\Domain\Platform\Notifications;

use App\Domain\Tenancy\Models\Organization;
use App\Support\Mail\PlatformMailMessage;
use App\Support\Mail\RetriesDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Suspension, réactivation et accès support temporaire d'une organisation. */
final class OrganizationStatusNotification extends Notification implements ShouldQueue
{
    use Queueable, RetriesDelivery;

    /**
     * @param  'suspended'|'reactivated'|'support_access'  $kind
     * @param  array<string, string>  $details
     */
    public function __construct(public readonly Organization $organization, public readonly string $kind, public readonly array $details = [])
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = $this->organization->name;

        return match ($this->kind) {
            'suspended' => PlatformMailMessage::make('organization_suspended')
                ->subject("Organisation « {$name} » suspendue — NABA RESTO")
                ->greeting('Bonjour,')
                ->line("L'accès à l'espace de gestion de « {$name} » est suspendu.")
                ->line('Motif : '.($this->details['reason'] ?? 'non précisé').'.')
                ->line('Vos données sont conservées intégralement. Contactez l\'équipe NABA RESTO pour rétablir l\'accès.'),
            'reactivated' => PlatformMailMessage::make('organization_reactivated')
                ->subject("Organisation « {$name} » réactivée — NABA RESTO")
                ->greeting('Bonjour,')
                ->line("L'accès à l'espace de gestion de « {$name} » est rétabli.")
                ->action('Ouvrir NABA RESTO', route('app.dashboard')),
            default => PlatformMailMessage::make('support_access')
                ->subject("Accès support temporaire à « {$name} »")
                ->greeting('Bonjour,')
                ->line('Un membre de l\'équipe support NABA RESTO a ouvert un accès temporaire en lecture à votre organisation.')
                ->line('Motif : '.($this->details['reason'] ?? '—').'.')
                ->line('Fin de l\'accès : '.($this->details['expires_at'] ?? '—').' (UTC). Chaque consultation est journalisée.'),
        };
    }
}
