<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Domain\Integrations\IntegrationManager;
use App\Domain\Integrations\Models\OrganizationIntegration;
use App\Domain\Tenancy\Models\Organization;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class IntegrationController extends Controller
{
    public function __construct(private readonly IntegrationManager $manager) {}

    public function index(): Response
    {
        $usage = OrganizationIntegration::query()->selectRaw('connector, status, count(*) as total')->groupBy('connector', 'status')->get()
            ->groupBy('connector')->map(fn ($rows) => $rows->pluck('total', 'status')->map(fn ($v) => (int) $v)->all());

        return Inertia::render('super-admin/integrations/Index', [
            'connectors' => array_map(fn (string $k, array $c): array => [
                'key' => $k, 'name' => $c['name'], 'category' => $c['category'], 'description' => $c['description'], 'availability' => $c['availability'],
                'feature' => $c['feature'], 'enabled' => $this->manager->globallyEnabled($k), 'usage' => $usage[$k] ?? [],
                'fields' => array_values(array_map(fn (array $f): string => $f['label'], $c['fields'])),
            ], array_keys($this->manager->catalog()), $this->manager->catalog()),
            'categories' => config('integrations.categories'),
            'recent' => OrganizationIntegration::query()->with('organization:id,ulid,name')->latest('updated_at')->limit(15)->get()
                ->map(fn (OrganizationIntegration $i): array => [
                    'connector' => $this->manager->catalog()[$i->connector]['name'] ?? $i->connector, 'status' => $i->status,
                    'organization' => $i->organization->name, 'organization_ulid' => $i->organization->ulid, 'at' => $i->updated_at->toIso8601String(), 'error' => $i->last_error,
                ])->all(),
        ]);
    }

    public function configure(Request $request, Organization $organization, string $connector): RedirectResponse
    {
        $fields = $this->manager->catalog()[$connector]['fields'] ?? abort(404);
        $rules = [];
        foreach (array_keys($fields) as $field) {
            $rules["config.{$field}"] = ['nullable', 'string', 'max:500'];
        }
        $data = $request->validate($rules);
        /** @var User $user */
        $user = $request->user();
        /** @var array<string, string|null> $config */
        $config = $data['config'] ?? [];
        $this->manager->enable($organization, $connector, $config, $user);

        return back()->with('success', 'Connecteur configuré. Il restera « en attente » jusqu\'à sa mise en service.');
    }

    public function revoke(Request $request, OrganizationIntegration $integration): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->manager->revoke($integration, $user);

        return back()->with('success', 'Connecteur révoqué et identifiants effacés.');
    }
}
