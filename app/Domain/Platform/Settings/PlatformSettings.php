<?php

declare(strict_types=1);

namespace App\Domain\Platform\Settings;

use App\Domain\Platform\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * Accès typé aux paramètres de la plateforme, avec valeurs par défaut.
 * Lecture mise en cache (invalidée à chaque écriture).
 */
final class PlatformSettings
{
    private const string CACHE_KEY = 'platform-settings:v1';

    /** @var array<string, array<string, mixed>>|null */
    private ?array $loaded = null;

    /** @return array<string, array<string, mixed>> */
    public static function defaults(): array
    {
        return [
            'identity' => [
                'name' => 'NABA RESTO',
                'publisher' => 'ECOM TOUCH',
                'support_email' => null,
                'support_phone' => null,
            ],
            'commercial' => [
                'default_currency' => 'XOF',
                'grace_days' => 7,
            ],
            'localization' => [
                'countries' => ['BF', 'CI', 'SN', 'ML', 'NE', 'TG', 'BJ', 'GN', 'CM', 'FR'],
                'currencies' => ['XOF', 'XAF', 'GNF', 'EUR'],
                'languages' => ['fr'],
                'planned_languages' => ['en'],
                'default_timezone' => 'Africa/Ouagadougou',
            ],
            'registration' => [
                'open' => true,
                'default_plan_code' => 'professionnel',
                'trial_days' => 14,
            ],
            'security' => [
                'password_min_length' => 8,
                'platform_two_factor' => true,
            ],
            'smtp' => [
                'host' => 'smtp.hostinger.com',
                'port' => 465,
                'encryption' => 'ssl',
                'username' => null,
                'from_address' => null,
                'from_name' => 'NABA RESTO',
                'reply_to' => null,
                'sandbox' => true,
            ],
            'notifications' => [
                'alert_email' => null,
                'notify_new_organization' => true,
                'notify_failed_mail' => true,
                'trial_reminder_days' => 3,
            ],
            'integrations' => [
                'enabled' => [],
            ],
            'maintenance' => [
                'enabled' => false,
                'message' => 'NABA RESTO est en maintenance. Merci de réessayer dans quelques minutes.',
                'started_at' => null,
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function group(string $group): array
    {
        $defaults = self::defaults()[$group] ?? throw new InvalidArgumentException("Groupe inconnu : {$group}");

        return array_replace($defaults, $this->all()[$group] ?? []);
    }

    public function get(string $group, string $key, mixed $default = null): mixed
    {
        return $this->group($group)[$key] ?? $default;
    }

    public function hasSecret(string $group, string $key): bool
    {
        return $this->secret($group, $key) !== null;
    }

    public function secret(string $group, string $key): ?string
    {
        $secrets = PlatformSetting::query()->find($group)->secrets ?? [];
        $value = $secrets[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, string|null>  $secrets  null = conserver, '' = effacer
     */
    public function update(string $group, array $values, ?User $by = null, array $secrets = []): void
    {
        $defaults = self::defaults()[$group] ?? throw new InvalidArgumentException("Groupe inconnu : {$group}");
        $setting = PlatformSetting::query()->firstOrNew(['group' => $group]);
        $setting->values = array_replace($defaults, $setting->values ?? [], array_intersect_key($values, $defaults));

        if ($secrets !== []) {
            $current = $setting->secrets ?? [];
            foreach ($secrets as $key => $value) {
                if ($value === null) {
                    continue;
                }
                if ($value === '') {
                    unset($current[$key]);
                } else {
                    $current[$key] = $value;
                }
            }
            $setting->secrets = $current;
        }
        $setting->updated_by = $by?->id;
        $setting->save();
        $this->flush();
    }

    public function flush(): void
    {
        $this->loaded = null;
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, array<string, mixed>> */
    private function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }
        /** @var array<string, array<string, mixed>> $rows */
        $rows = Cache::remember(self::CACHE_KEY, 300, fn (): array => PlatformSetting::query()
            ->get(['group', 'values'])
            ->mapWithKeys(fn (PlatformSetting $s): array => [$s->group => $s->values])
            ->all());

        return $this->loaded = $rows;
    }
}
