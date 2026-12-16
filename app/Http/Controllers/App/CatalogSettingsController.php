<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\OptionGroup;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\TaxRate;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Tenancy\TenantContext;
use App\Http\Controllers\Controller;
use App\Support\Money\Currency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Catégories, taux de taxe et groupes de suppléments. */
final class CatalogSettingsController extends Controller
{
    public function __construct(private readonly TenantContext $context, private readonly RecordAudit $audit) {}

    public function index(): Response
    {
        Gate::authorize(Permission::CatalogView->value);
        $org = $this->context->organizationId();
        $currency = $this->context->organization()->default_currency;

        return Inertia::render('app/catalog/Settings', [
            'currency' => $currency,
            'colors' => Category::COLORS,
            'categories' => Category::query()->where('organization_id', $org)->withCount('products')->orderBy('sort_order')->orderBy('name')->get()
                ->map(fn (Category $c): array => ['ulid' => $c->ulid, 'name' => $c->name, 'color' => $c->color, 'sort_order' => $c->sort_order, 'is_active' => $c->is_active, 'products_count' => (int) $c->products_count])->all(),
            'taxRates' => TaxRate::query()->where('organization_id', $org)->orderBy('name')->get()
                ->map(fn (TaxRate $t): array => ['ulid' => $t->ulid, 'name' => $t->name, 'rate' => $this->bpToInput($t->rate_bp), 'label' => $t->label(), 'is_active' => $t->is_active, 'is_default' => $t->is_default,
                    'used' => Product::query()->where('tax_rate_id', $t->id)->exists()])->all(),
            'optionGroups' => OptionGroup::query()->with('options')->where('organization_id', $org)->orderBy('name')->get()
                ->map(fn (OptionGroup $g): array => ['ulid' => $g->ulid, 'name' => $g->name, 'min_select' => $g->min_select, 'max_select' => $g->max_select,
                    'options' => $g->options->map(fn ($o): array => ['name' => $o->name, 'price' => Currency::toInput($o->price_delta_minor, $currency)])->all()])->all(),
            'canManage' => Gate::allows(Permission::CatalogManage->value),
            'canManageTax' => Gate::allows(Permission::TaxManage->value),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::CatalogManage->value);
        $category = new Category($this->categoryData($request, null));
        $category->organization_id = $this->context->organizationId();
        $category->save();
        $this->audit->handle('catalog.category_created', $request->user(), $category->organization_id, $category);

        return back()->with('success', "Catégorie « {$category->name} » créée.");
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize(Permission::CatalogManage->value);
        $category->fill($this->categoryData($request, $category))->save();

        return back()->with('success', 'Catégorie enregistrée.');
    }

    public function destroyCategory(Request $request, Category $category): RedirectResponse
    {
        Gate::authorize(Permission::CatalogManage->value);
        if ($category->products()->exists()) {
            return back()->with('error', 'Cette catégorie contient des produits : déplacez-les ou désactivez la catégorie.');
        }
        $category->delete();
        $this->audit->handle('catalog.category_deleted', $request->user(), $this->context->organizationId(), null, ['name' => $category->name]);

        return back()->with('success', 'Catégorie supprimée.');
    }

    public function storeTax(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::TaxManage->value);
        $data = $this->taxData($request, null);
        DB::transaction(function () use ($data, $request): void {
            if ($data['is_default']) {
                TaxRate::query()->where('organization_id', $this->context->organizationId())->update(['is_default' => false]);
            }
            $tax = new TaxRate($data);
            $tax->organization_id = $this->context->organizationId();
            $tax->save();
            $this->audit->handle('catalog.tax_created', $request->user(), $tax->organization_id, $tax, ['rate_bp' => $tax->rate_bp]);
        });

        return back()->with('success', 'Taux de taxe créé.');
    }

    public function updateTax(Request $request, TaxRate $taxRate): RedirectResponse
    {
        Gate::authorize(Permission::TaxManage->value);
        $data = $this->taxData($request, $taxRate);
        DB::transaction(function () use ($data, $taxRate, $request): void {
            if ($data['is_default']) {
                TaxRate::query()->where('organization_id', $this->context->organizationId())->whereKeyNot($taxRate->id)->update(['is_default' => false]);
            }
            $before = $taxRate->rate_bp;
            $taxRate->fill($data)->save();
            $this->audit->handle('catalog.tax_updated', $request->user(), $taxRate->organization_id, $taxRate, ['before' => $before, 'after' => $taxRate->rate_bp]);
        });

        return back()->with('success', 'Taux de taxe enregistré.');
    }

    public function destroyTax(Request $request, TaxRate $taxRate): RedirectResponse
    {
        Gate::authorize(Permission::TaxManage->value);
        if (Product::query()->where('tax_rate_id', $taxRate->id)->exists()) {
            return back()->with('error', 'Ce taux est utilisé par des produits : désactivez-le plutôt que de le supprimer.');
        }
        $taxRate->delete();

        return back()->with('success', 'Taux de taxe supprimé.');
    }

    public function storeGroup(Request $request): RedirectResponse
    {
        Gate::authorize(Permission::CatalogManage->value);
        $this->saveGroup($request, null);

        return back()->with('success', 'Groupe de suppléments créé.');
    }

    public function updateGroup(Request $request, OptionGroup $optionGroup): RedirectResponse
    {
        Gate::authorize(Permission::CatalogManage->value);
        $this->saveGroup($request, $optionGroup);

        return back()->with('success', 'Groupe de suppléments enregistré.');
    }

    public function destroyGroup(OptionGroup $optionGroup): RedirectResponse
    {
        Gate::authorize(Permission::CatalogManage->value);
        $optionGroup->delete();

        return back()->with('success', 'Groupe de suppléments supprimé (retiré des produits).');
    }

    /** @return array{name: string, color: string, sort_order: int, is_active: bool} */
    private function categoryData(Request $request, ?Category $category): array
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('catalog_categories', 'name')->where('organization_id', $this->context->organizationId())->ignore($category?->id)],
            'color' => ['required', Rule::in(Category::COLORS)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ]);

        return ['name' => $v['name'], 'color' => $v['color'], 'sort_order' => (int) ($v['sort_order'] ?? 0), 'is_active' => (bool) ($v['is_active'] ?? true)];
    }

    /** @return array{name: string, rate_bp: int, is_active: bool, is_default: bool} */
    private function taxData(Request $request, ?TaxRate $tax): array
    {
        $v = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('tax_rates', 'name')->where('organization_id', $this->context->organizationId())->ignore($tax?->id)],
            'rate' => ['required', 'string', 'regex:/^\d{1,3}([.,]\d{1,2})?$/'],
            'is_active' => ['boolean'],
            'is_default' => ['boolean'],
        ], ['rate.regex' => 'Saisissez un pourcentage, par exemple 18 ou 5,5.']);
        $bp = (int) Currency::toMinor(str_replace('.', ',', $v['rate']), 'EUR'); // deux décimales → points de base
        if ($bp > 10000) {
            throw ValidationException::withMessages(['rate' => 'Le taux ne peut pas dépasser 100 %.']);
        }

        return ['name' => $v['name'], 'rate_bp' => $bp, 'is_active' => (bool) ($v['is_active'] ?? true), 'is_default' => (bool) ($v['is_default'] ?? false)];
    }

    private function saveGroup(Request $request, ?OptionGroup $group): void
    {
        $org = $this->context->organizationId();
        $currency = $this->context->organization()->default_currency;
        $v = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('option_groups', 'name')->where('organization_id', $org)->ignore($group?->id)],
            'min_select' => ['required', 'integer', 'min:0', 'max:20'],
            'max_select' => ['required', 'integer', 'min:1', 'max:20', 'gte:min_select'],
            'options' => ['required', 'array', 'min:1', 'max:30'],
            'options.*.name' => ['required', 'string', 'max:80', 'distinct'],
            'options.*.price' => ['nullable', 'string', 'max:20'],
        ]);
        $options = [];
        foreach (array_values($v['options']) as $i => $o) {
            try {
                $options[] = ['name' => $o['name'], 'price_delta_minor' => Currency::toMinor($o['price'] ?? '', $currency) ?? 0, 'sort_order' => $i];
            } catch (\InvalidArgumentException) {
                throw ValidationException::withMessages(["options.{$i}.price" => "Montant invalide pour la devise {$currency}."]);
            }
        }
        DB::transaction(function () use ($group, $v, $options, $org, $request): void {
            $group ??= new OptionGroup;
            $group->organization_id = $org;
            $group->fill(['name' => $v['name'], 'min_select' => (int) $v['min_select'], 'max_select' => (int) $v['max_select']])->save();
            $group->options()->delete();
            foreach ($options as $o) {
                $group->options()->create(['organization_id' => $org, ...$o]);
            }
            $this->audit->handle('catalog.option_group_saved', $request->user(), $org, $group, ['options' => count($options)]);
        });
    }

    private function bpToInput(int $bp): string
    {
        return Currency::toInput($bp, 'EUR') === '' ? '0' : rtrim(rtrim(Currency::toInput($bp, 'EUR'), '0'), ',');
    }
}
