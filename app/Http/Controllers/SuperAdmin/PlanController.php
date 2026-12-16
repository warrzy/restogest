<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Billing\Enums\PlanFeature;
use App\Domain\Billing\Models\Plan;
use App\Domain\Billing\Models\Subscription;
use App\Http\Controllers\Controller;
use App\Support\Money\Currency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class PlanController extends Controller
{
    public function index(): Response
    {
        $counts = Subscription::query()->current()->selectRaw('plan_id, count(*) as total')->groupBy('plan_id')->pluck('total', 'plan_id');
        $outdated = Subscription::query()->current()->join('plans', 'plans.id', '=', 'subscriptions.plan_id')
            ->whereColumn('subscriptions.plan_version', '<', 'plans.version')->selectRaw('plan_id, count(*) as total')->groupBy('plan_id')->pluck('total', 'plan_id');

        return Inertia::render('super-admin/plans/Index', [
            'plans' => Plan::query()->ordered()->get()->map(fn (Plan $p): array => [
                ...$this->present($p),
                'subscriptions_count' => (int) ($counts[$p->id] ?? 0),
                'outdated_count' => (int) ($outdated[$p->id] ?? 0),
            ])->all(),
            'features' => PlanFeature::options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('super-admin/plans/Form', ['plan' => null, 'features' => PlanFeature::options(), 'currencies' => Currency::supported()]);
    }

    public function edit(Plan $plan): Response
    {
        return Inertia::render('super-admin/plans/Form', [
            'plan' => [...$this->present($plan), 'subscriptions_count' => Subscription::query()->current()->where('plan_id', $plan->id)->count()],
            'features' => PlanFeature::options(),
            'currencies' => Currency::supported(),
        ]);
    }

    public function store(Request $request, RecordAudit $audit): RedirectResponse
    {
        $data = $this->validated($request, null);
        $plan = DB::transaction(function () use ($data, $request, $audit): Plan {
            $plan = Plan::query()->create($data);
            $audit->handle('plan.created', $request->user(), null, $plan, ['after' => $plan->terms()]);

            return $plan;
        });

        return redirect()->route('super-admin.plans.index')->with('success', "Offre « {$plan->name} » créée.");
    }

    /** Toute modification crée une nouvelle version ; les contrats en cours gardent leurs conditions figées. */
    public function update(Request $request, Plan $plan, RecordAudit $audit): RedirectResponse
    {
        $data = $this->validated($request, $plan);
        DB::transaction(function () use ($plan, $data, $request, $audit): void {
            $before = $plan->terms() + ['is_active' => $plan->is_active, 'is_public' => $plan->is_public, 'sort_order' => $plan->sort_order, 'name' => $plan->name, 'description' => $plan->description];
            $plan->fill($data);
            if (! $plan->isDirty()) {
                return;
            }
            $plan->version = $plan->version + 1;
            $plan->save();
            $after = $plan->terms() + ['is_active' => $plan->is_active, 'is_public' => $plan->is_public, 'sort_order' => $plan->sort_order, 'name' => $plan->name, 'description' => $plan->description];
            $audit->handle('plan.updated', $request->user(), null, $plan, ['version' => $plan->version, 'changes' => self::diff($before, $after)]);
        });

        return redirect()->route('super-admin.plans.index')->with('success', "Offre « {$plan->name} » enregistrée (version {$plan->version}). Les abonnements en cours conservent leurs conditions.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Plan $plan): array
    {
        $rules = [
            'code' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9_]+$/', Rule::unique('plans', 'code')->ignore($plan?->id)],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'currency' => ['required', 'string', Rule::in(Currency::supported())],
            'price_monthly' => ['nullable', 'string', 'max:20'],
            'price_yearly' => ['nullable', 'string', 'max:20'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'features' => ['array'],
            'features.*' => ['string', Rule::in(array_column(PlanFeature::options(), 'value'))],
            'is_active' => ['boolean'],
            'is_public' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ];
        foreach (Plan::LIMIT_FIELDS as $field) {
            $rules[$field] = ['nullable', 'integer', 'min:0', 'max:1000000'];
            $rules["{$field}_unlimited"] = ['boolean'];
        }
        $v = $request->validate($rules);

        $data = [
            'code' => $v['code'], 'name' => $v['name'], 'description' => $v['description'] ?? null, 'currency' => $v['currency'],
            'trial_days' => (int) $v['trial_days'], 'features' => array_values(array_unique($v['features'] ?? [])),
            'is_active' => (bool) ($v['is_active'] ?? false), 'is_public' => (bool) ($v['is_public'] ?? false), 'sort_order' => (int) $v['sort_order'],
        ];
        try {
            $data['price_monthly_minor'] = Currency::toMinor($v['price_monthly'] ?? null, $v['currency']);
        } catch (\InvalidArgumentException) {
            throw ValidationException::withMessages(['price_monthly' => 'Montant invalide pour la devise '.$v['currency'].'.']);
        }
        try {
            $data['price_yearly_minor'] = Currency::toMinor($v['price_yearly'] ?? null, $v['currency']);
        } catch (\InvalidArgumentException) {
            throw ValidationException::withMessages(['price_yearly' => 'Montant invalide pour la devise '.$v['currency'].'.']);
        }
        foreach (Plan::LIMIT_FIELDS as $field) {
            $unlimited = (bool) ($v["{$field}_unlimited"] ?? false);
            if (! $unlimited && ! isset($v[$field])) {
                throw ValidationException::withMessages([$field => 'Indiquez une limite ou cochez « Illimité ».']);
            }
            $data[$field] = $unlimited ? null : (int) $v[$field];
        }

        return $data;
    }

    /** @return array<string, mixed> */
    public static function present(Plan $p): array
    {
        return [
            'ulid' => $p->ulid, 'code' => $p->code, 'name' => $p->name, 'description' => $p->description, 'currency' => $p->currency,
            'price_monthly_minor' => $p->price_monthly_minor, 'price_yearly_minor' => $p->price_yearly_minor,
            'price_monthly' => Currency::toInput($p->price_monthly_minor, $p->currency), 'price_yearly' => Currency::toInput($p->price_yearly_minor, $p->currency),
            'trial_days' => $p->trial_days, 'limits' => $p->terms()['limits'], 'features' => $p->features,
            'is_active' => $p->is_active, 'is_public' => $p->is_public, 'sort_order' => $p->sort_order, 'version' => $p->version,
            'updated_at' => $p->updated_at->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{before: mixed, after: mixed}>
     */
    private static function diff(array $before, array $after): array
    {
        $out = [];
        foreach ($after as $key => $value) {
            if (($before[$key] ?? null) !== $value) {
                $out[$key] = ['before' => $before[$key] ?? null, 'after' => $value];
            }
        }

        return $out;
    }
}
