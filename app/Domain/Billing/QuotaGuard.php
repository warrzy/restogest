<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use App\Domain\Billing\Models\Plan;
use App\Domain\Billing\Models\Subscription;
use App\Domain\Catalog\Models\Product;
use App\Domain\Identity\Models\Invitation;
use App\Domain\Identity\Models\Membership;
use App\Domain\Platform\Settings\PlatformSettings;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\Models\Organization;
use Illuminate\Validation\ValidationException;

/**
 * Quotas appliqués côté serveur. Source : conditions figées de l'abonnement
 * courant, à défaut l'offre par défaut des paramètres, à défaut aucune limite.
 *
 * Politique de réduction : un quota inférieur à l'usage ne supprime ni ne
 * désactive rien ; seules les nouvelles créations sont refusées.
 */
final class QuotaGuard
{
    public const array RESOURCES = [
        'establishments' => ['limit' => 'max_establishments', 'label' => 'établissements'],
        'users' => ['limit' => 'max_users', 'label' => 'utilisateurs'],
        'registers' => ['limit' => 'max_registers', 'label' => 'caisses'],
        'products' => ['limit' => 'max_products', 'label' => 'produits'],
    ];

    public function __construct(private readonly PlatformSettings $settings) {}

    public function limit(Organization $organization, string $resource): ?int
    {
        $key = self::RESOURCES[$resource]['limit'];
        $subscription = Subscription::query()->where('organization_id', $organization->id)->current()->latest('id')->first();
        if ($subscription !== null) {
            return $subscription->limit($key);
        }
        $code = $this->settings->get('registration', 'default_plan_code');
        $plan = is_string($code) ? Plan::query()->where('code', $code)->first() : null;
        $value = $plan?->{$key};

        return $value === null ? null : (int) $value;
    }

    public function usage(Organization $organization, string $resource): int
    {
        return match ($resource) {
            'establishments' => Establishment::query()->where('organization_id', $organization->id)->count(),
            'users' => Membership::query()->where('organization_id', $organization->id)->active()->count()
                + Invitation::query()->where('organization_id', $organization->id)->pending()->count(),
            'products' => Product::query()->where('organization_id', $organization->id)->count(),
            default => 0, // caisses : module à venir (P5)
        };
    }

    /** Refuse la création de $adding éléments si elle dépasse la limite. */
    public function ensureCanAdd(Organization $organization, string $resource, int $adding = 1, string $field = 'quota'): void
    {
        $limit = $this->limit($organization, $resource);
        if ($limit === null) {
            return;
        }
        $usage = $this->usage($organization, $resource);
        if ($usage + $adding > $limit) {
            $label = self::RESOURCES[$resource]['label'];
            throw ValidationException::withMessages([
                $field => "Votre offre autorise {$limit} {$label} ({$usage} utilisés). Contactez NABA RESTO pour changer d'offre.",
            ]);
        }
    }

    /** @return array<string, array{label: string, limit: int|null, usage: int, over: bool}> */
    public function summary(Organization $organization): array
    {
        $out = [];
        foreach (self::RESOURCES as $resource => $meta) {
            $limit = $this->limit($organization, $resource);
            $usage = $this->usage($organization, $resource);
            $out[$resource] = ['label' => $meta['label'], 'limit' => $limit, 'usage' => $usage, 'over' => $limit !== null && $usage > $limit];
        }

        return $out;
    }
}
