<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Billing\Models\Plan;
use App\Domain\Integrations\IntegrationManager;
use App\Domain\Platform\Settings\PlatformSettings;
use App\Http\Controllers\Controller;
use App\Support\Money\Currency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class SettingsController extends Controller
{
    public const array GROUPS = [
        'identity' => 'Identité de la plateforme',
        'commercial' => 'Paramètres commerciaux',
        'localization' => 'Pays, devises, langues et fuseaux',
        'registration' => 'Inscription et durée d\'essai',
        'security' => 'Sécurité',
        'notifications' => 'Notifications',
        'integrations' => 'Intégrations',
        'maintenance' => 'Maintenance',
    ];

    public function __construct(private readonly PlatformSettings $settings) {}

    public function edit(string $group, IntegrationManager $integrations): Response
    {
        abort_unless(isset(self::GROUPS[$group]), 404);

        return Inertia::render('super-admin/settings/Edit', [
            'group' => $group,
            'groups' => array_map(fn (string $k, string $l): array => ['key' => $k, 'label' => $l], array_keys(self::GROUPS), self::GROUPS),
            'values' => $this->settings->group($group),
            'options' => [
                'currencies' => Currency::supported(),
                'timezones' => ['Africa/Ouagadougou', 'Africa/Abidjan', 'Africa/Dakar', 'Africa/Bamako', 'Africa/Niamey', 'Africa/Lome', 'Africa/Porto-Novo', 'Africa/Conakry', 'Africa/Douala', 'Europe/Paris', 'UTC'],
                'plans' => Plan::query()->where('is_active', true)->ordered()->get(['code', 'name']),
                'connectors' => array_map(fn (string $k, array $c): array => ['key' => $k, 'name' => $c['name'], 'availability' => $c['availability'], 'enabled' => $integrations->globallyEnabled($k)], array_keys($integrations->catalog()), $integrations->catalog()),
            ],
        ]);
    }

    public function update(Request $request, string $group, RecordAudit $audit): RedirectResponse
    {
        abort_unless(isset(self::GROUPS[$group]), 404);
        $data = $request->validate($this->rules($group));
        if ($group === 'security') {
            $data['platform_two_factor'] = true; // non désactivable
        }
        if ($group === 'maintenance') {
            $wasEnabled = (bool) $this->settings->get('maintenance', 'enabled');
            $data['started_at'] = $data['enabled'] ? ($wasEnabled ? $this->settings->get('maintenance', 'started_at') : now()->toIso8601String()) : null;
            if ($wasEnabled !== (bool) $data['enabled']) {
                $audit->handle($data['enabled'] ? 'platform.maintenance_enabled' : 'platform.maintenance_disabled', $request->user());
            }
        }
        $this->settings->update($group, $data, $request->user());
        $audit->handle('platform.settings_updated', $request->user(), null, null, ['group' => $group]);

        return back()->with('success', 'Paramètres enregistrés.');
    }

    /** @return array<string, list<mixed>> */
    private function rules(string $group): array
    {
        return match ($group) {
            'identity' => ['name' => ['required', 'string', 'max:60'], 'publisher' => ['required', 'string', 'max:100'], 'support_email' => ['nullable', 'email:rfc', 'max:255'], 'support_phone' => ['nullable', 'string', 'max:32']],
            'commercial' => ['default_currency' => ['required', Rule::in(Currency::supported())], 'grace_days' => ['required', 'integer', 'min:0', 'max:90']],
            'localization' => [
                'countries' => ['required', 'array', 'min:1'], 'countries.*' => ['string', 'size:2', 'regex:/^[A-Z]{2}$/'],
                'currencies' => ['required', 'array', 'min:1'], 'currencies.*' => [Rule::in(Currency::supported())],
                'languages' => ['required', 'array'], 'languages.*' => [Rule::in(['fr'])],
                'default_timezone' => ['required', 'timezone:all'],
            ],
            'registration' => ['open' => ['boolean'], 'default_plan_code' => ['nullable', 'string', 'exists:plans,code'], 'trial_days' => ['required', 'integer', 'min:0', 'max:365']],
            'security' => ['password_min_length' => ['required', 'integer', 'min:8', 'max:64']],
            'notifications' => ['alert_email' => ['nullable', 'email:rfc', 'max:255'], 'notify_new_organization' => ['boolean'], 'notify_failed_mail' => ['boolean'], 'trial_reminder_days' => ['required', 'integer', 'min:1', 'max:30']],
            'integrations' => ['enabled' => ['array'], 'enabled.*' => ['boolean']],
            'maintenance' => ['enabled' => ['required', 'boolean'], 'message' => ['required', 'string', 'max:300']],
            default => [],
        };
    }
}
