<?php

declare(strict_types=1);

namespace App\Domain\Integrations;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Billing\SubscriptionManager;
use App\Domain\Integrations\Models\IntegrationSyncLog;
use App\Domain\Integrations\Models\OrganizationIntegration;
use App\Domain\Platform\Settings\PlatformSettings;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Activation, configuration et révocation des connecteurs par organisation.
 * Aucun appel externe : la configuration est enregistrée (chiffrée) et le
 * connecteur reste « en attente » jusqu'à l'implémentation de sa liaison.
 */
final readonly class IntegrationManager
{
    public function __construct(
        private PlatformSettings $settings,
        private SubscriptionManager $subscriptions,
        private RecordAudit $audit,
    ) {}

    /** @return array<string, array{name: string, category: string, availability: string, feature: string|null, description: string, fields: array<string, array{label: string, secret: bool}>}> */
    public function catalog(): array
    {
        /** @var array<string, array{name: string, category: string, availability: string, feature: string|null, description: string, fields: array<string, array{label: string, secret: bool}>}> $connectors */
        $connectors = config('integrations.connectors');

        return $connectors;
    }

    public function globallyEnabled(string $key): bool
    {
        $enabled = (array) $this->settings->get('integrations', 'enabled', []);

        return (bool) ($enabled[$key] ?? ($this->catalog()[$key]['availability'] ?? 'planned') === 'available');
    }

    /** Raison pour laquelle le connecteur ne peut pas être activé, ou null. */
    public function blocker(Organization $organization, string $key): ?string
    {
        $connector = $this->catalog()[$key] ?? null;
        if ($connector === null) {
            return 'Connecteur inconnu.';
        }
        if ($connector['availability'] !== 'available') {
            return 'Connecteur prévu, pas encore disponible.';
        }
        if (! $this->globallyEnabled($key)) {
            return 'Connecteur désactivé pour toute la plateforme.';
        }
        if ($connector['feature'] !== null) {
            $features = $this->subscriptions->current($organization)?->terms['features'] ?? [];
            if (! in_array($connector['feature'], $features, true)) {
                return 'Non inclus dans l\'offre de l\'organisation.';
            }
        }

        return null;
    }

    /** @param array<string, string|null> $config */
    public function enable(Organization $organization, string $key, array $config, User $by): OrganizationIntegration
    {
        $blocker = $this->blocker($organization, $key);
        if ($blocker !== null) {
            throw ValidationException::withMessages(['connector' => $blocker]);
        }
        $fields = $this->catalog()[$key]['fields'];
        $integration = OrganizationIntegration::query()->firstOrNew(['organization_id' => $organization->id, 'connector' => $key]);
        $current = $integration->exists ? ($integration->config ?? []) : [];
        foreach ($fields as $field => $meta) {
            $value = $config[$field] ?? null;
            if ($value !== null && $value !== '') {
                $current[$field] = (string) $value;
            } elseif (! $meta['secret']) {
                unset($current[$field]);
            }
        }
        $complete = array_diff(array_keys($fields), array_keys($current)) === [];
        $integration->fill([
            'config' => $current,
            'status' => $complete ? 'pending' : 'inactive',
            'enabled_at' => $integration->enabled_at ?? now(),
            'revoked_at' => null,
            'updated_by' => $by->id,
        ])->save();
        $this->log($integration, 'config', 'ok', $complete
            ? 'Configuration enregistrée. Liaison en attente de mise en service.'
            : 'Configuration partielle enregistrée.');
        $this->audit->handle('integration.configured', $by, $organization->id, $integration, ['connector' => $key, 'complete' => $complete]);

        return $integration;
    }

    public function revoke(OrganizationIntegration $integration, User $by): void
    {
        $integration->fill(['status' => 'revoked', 'revoked_at' => now(), 'config' => [], 'updated_by' => $by->id])->save();
        $this->log($integration, 'config', 'ok', 'Connecteur révoqué, identifiants effacés.');
        $this->audit->handle('integration.revoked', $by, $integration->organization_id, $integration, ['connector' => $integration->connector]);
    }

    private function log(OrganizationIntegration $integration, string $direction, string $status, string $message): void
    {
        IntegrationSyncLog::query()->create([
            'organization_integration_id' => $integration->id,
            'direction' => $direction,
            'status' => $status,
            'message' => $message,
        ]);
    }
}
