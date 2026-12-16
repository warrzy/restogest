<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Billing\QuotaGuard;
use App\Domain\Catalog\Actions\ImportProducts;
use App\Domain\Catalog\Actions\SaveProduct;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\OptionGroup;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\TaxRate;
use App\Domain\Identity\Enums\Permission;
use App\Domain\Tenancy\TenantContext;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Money\Currency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CatalogController extends Controller
{
    public function __construct(private readonly TenantContext $context) {}

    public function index(Request $request, QuotaGuard $quotas): Response
    {
        Gate::authorize(Permission::CatalogView->value);
        $org = $this->context->organizationId();
        $filters = $request->only(['q', 'categorie', 'disponibilite']);
        $query = Product::query()->with(['category:id,ulid,name,color', 'taxRate:id,name,rate_bp'])->withCount('variants')->where('organization_id', $org);
        if (is_string($filters['q'] ?? null) && trim($filters['q']) !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower(trim($filters['q']))).'%';
            $query->where(fn ($w) => $w->whereRaw('lower(name) like ?', [$like])->orWhereRaw('lower(coalesce(sku, \'\')) like ?', [$like]));
        }
        if (is_string($filters['categorie'] ?? null) && $filters['categorie'] !== '') {
            $query->whereHas('category', fn ($c) => $c->where('ulid', $filters['categorie']));
        }
        if (($filters['disponibilite'] ?? null) === 'oui') {
            $query->where('is_available', true);
        } elseif (($filters['disponibilite'] ?? null) === 'non') {
            $query->where('is_available', false);
        }
        $quota = $quotas->summary($this->context->organization())['products'];

        return Inertia::render('app/catalog/Index', [
            'products' => $query->orderBy('sort_order')->orderBy('name')->paginate(30)->withQueryString()->through(fn (Product $p): array => [
                'ulid' => $p->ulid, 'name' => $p->name, 'sku' => $p->sku, 'price_minor' => $p->price_minor, 'currency' => $p->currency,
                'is_available' => $p->is_available, 'variants_count' => (int) $p->variants_count,
                'category' => ['name' => $p->category->name, 'color' => $p->category->color],
                'tax' => $p->taxRate === null ? null : $p->taxRate->name,
            ]),
            'categories' => Category::query()->where('organization_id', $org)->withCount('products')->orderBy('sort_order')->orderBy('name')->get()
                ->map(fn (Category $c): array => ['ulid' => $c->ulid, 'name' => $c->name, 'color' => $c->color, 'is_active' => $c->is_active, 'count' => (int) $c->products_count])->all(),
            'filters' => $filters,
            'quota' => $quota,
            'canManage' => Gate::allows(Permission::CatalogManage->value),
            'importErrors' => $request->session()->get('import_errors', []),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize(Permission::CatalogManage->value);

        return Inertia::render('app/catalog/ProductForm', ['product' => null, ...$this->formOptions()]);
    }

    public function edit(Product $product): Response
    {
        Gate::authorize(Permission::CatalogManage->value);
        $product->load(['variants', 'optionGroups:id,ulid', 'category:id,ulid', 'taxRate:id,ulid']);

        return Inertia::render('app/catalog/ProductForm', [
            'product' => [
                'ulid' => $product->ulid, 'name' => $product->name, 'description' => $product->description, 'sku' => $product->sku,
                'category' => $product->category->ulid, 'tax_rate' => $product->taxRate?->ulid,
                'price' => Currency::toInput($product->price_minor, $product->currency), 'is_available' => $product->is_available,
                'sort_order' => $product->sort_order,
                'variants' => $product->variants->map(fn ($v): array => ['name' => $v->name, 'price' => Currency::toInput($v->price_minor, $product->currency)])->all(),
                'option_groups' => $product->optionGroups->pluck('ulid')->all(),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request, SaveProduct $save): RedirectResponse
    {
        Gate::authorize(Permission::CatalogManage->value);
        [$data, $variants, $groups] = $this->validated($request, null);
        $product = $save->handle($this->context->organization(), null, $data, $variants, $groups, $this->user($request));

        return redirect()->route('app.catalog.index')->with('success', "Produit « {$product->name} » créé.");
    }

    public function update(Request $request, Product $product, SaveProduct $save): RedirectResponse
    {
        Gate::authorize(Permission::CatalogManage->value);
        [$data, $variants, $groups] = $this->validated($request, $product);
        $save->handle($this->context->organization(), $product, $data, $variants, $groups, $this->user($request));

        return redirect()->route('app.catalog.index')->with('success', "Produit « {$product->name} » enregistré.");
    }

    public function destroy(Request $request, Product $product, RecordAudit $audit): RedirectResponse
    {
        Gate::authorize(Permission::CatalogManage->value);
        $product->delete();
        $audit->handle('catalog.product_deleted', $request->user(), $this->context->organizationId(), null, ['name' => $product->name, 'sku' => $product->sku]);

        return redirect()->route('app.catalog.index')->with('success', "Produit « {$product->name} » supprimé.");
    }

    public function export(Request $request, RecordAudit $audit): StreamedResponse
    {
        Gate::authorize(Permission::CatalogManage->value);
        $org = $this->context->organization();
        $audit->handle('catalog.exported', $request->user(), $org->id);

        return response()->streamDownload(function () use ($org): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }
            fwrite($out, "\u{FEFF}");
            fputcsv($out, ImportProducts::COLUMNS, ';', '"', '');
            Product::query()->with(['category:id,name', 'taxRate:id,name'])->where('organization_id', $org->id)->orderBy('name')
                ->chunk(500, function ($products) use ($out): void {
                    foreach ($products as $p) {
                        fputcsv($out, [$p->sku, $p->name, $p->category->name, Currency::toInput($p->price_minor, $p->currency), $p->taxRate?->name, $p->is_available ? 'oui' : 'non', $p->description], ';', '"', '');
                    }
                });
            fclose($out);
        }, 'catalogue-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request, ImportProducts $import): RedirectResponse
    {
        Gate::authorize(Permission::CatalogManage->value);
        $request->validate(['file' => ['required', 'file', 'max:2048', 'mimes:csv,txt']]);
        $file = $request->file('file');
        abort_if($file === null || is_array($file), 422);
        try {
            $result = $import->handle($this->context->organization(), $file->getRealPath(), $this->user($request));
        } catch (ValidationException $e) {
            return back()->with('import_errors', array_values($e->validator->errors()->all()));
        }
        if ($result['errors'] !== []) {
            return back()->with('import_errors', $result['errors'])->with('error', 'Import annulé : aucune ligne n\'a été enregistrée.');
        }

        return back()->with('success', "Import terminé : {$result['created']} produit(s) créé(s), {$result['updated']} mis à jour.");
    }

    /** @return array{0: array{name: string, description: ?string, sku: ?string, category_id: int, tax_rate_id: ?int, price_minor: int, is_available: bool, sort_order: int}, 1: list<array{name: string, price_minor: int}>, 2: list<string>} */
    private function validated(Request $request, ?Product $product): array
    {
        $org = $this->context->organizationId();
        $v = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'sku' => ['nullable', 'string', 'max:60', Rule::unique('products', 'sku')->where('organization_id', $org)->ignore($product?->id)],
            'category' => ['required', 'string', Rule::exists('catalog_categories', 'ulid')->where('organization_id', $org)],
            'tax_rate' => ['nullable', 'string', Rule::exists('tax_rates', 'ulid')->where('organization_id', $org)],
            'price' => ['required', 'string', 'max:20'],
            'is_available' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'variants' => ['array', 'max:20'],
            'variants.*.name' => ['required', 'string', 'max:60', 'distinct'],
            'variants.*.price' => ['required', 'string', 'max:20'],
            'option_groups' => ['array', 'max:20'],
            'option_groups.*' => ['string', Rule::exists('option_groups', 'ulid')->where('organization_id', $org)],
        ], [], ['category' => 'catégorie', 'price' => 'prix', 'variants.*.name' => 'nom de variante', 'variants.*.price' => 'prix de variante']);

        $currency = $this->context->organization()->default_currency;
        $money = function (string $value, string $field) use ($currency): int {
            try {
                return Currency::toMinor($value, $currency) ?? throw new \InvalidArgumentException;
            } catch (\InvalidArgumentException) {
                throw ValidationException::withMessages([$field => "Montant invalide pour la devise {$currency}."]);
            }
        };

        $variants = [];
        foreach (array_values($v['variants'] ?? []) as $i => $variant) {
            $variants[] = ['name' => trim($variant['name']), 'price_minor' => $money($variant['price'], "variants.{$i}.price")];
        }

        return [[
            'name' => $v['name'],
            'description' => $v['description'] ?? null,
            'sku' => isset($v['sku']) && trim($v['sku']) !== '' ? trim($v['sku']) : null,
            'category_id' => (int) Category::query()->where('organization_id', $org)->where('ulid', $v['category'])->value('id'),
            'tax_rate_id' => isset($v['tax_rate']) ? (int) TaxRate::query()->where('organization_id', $org)->where('ulid', $v['tax_rate'])->value('id') : null,
            'price_minor' => $money($v['price'], 'price'),
            'is_available' => (bool) ($v['is_available'] ?? true),
            'sort_order' => (int) ($v['sort_order'] ?? 0),
        ], $variants, array_values($v['option_groups'] ?? [])];
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        $org = $this->context->organizationId();

        return [
            'currency' => $this->context->organization()->default_currency,
            'categories' => Category::query()->where('organization_id', $org)->orderBy('sort_order')->orderBy('name')->get(['ulid', 'name'])->map(fn ($c): array => ['value' => $c->ulid, 'label' => $c->name])->all(),
            'taxRates' => TaxRate::query()->where('organization_id', $org)->where('is_active', true)->orderBy('name')->get()->map(fn (TaxRate $t): array => ['value' => $t->ulid, 'label' => "{$t->name} ({$t->label()})", 'default' => $t->is_default])->all(),
            'optionGroups' => OptionGroup::query()->where('organization_id', $org)->withCount('options')->orderBy('name')->get()->map(fn (OptionGroup $g): array => ['value' => $g->ulid, 'label' => "{$g->name} ({$g->options_count} choix)"])->all(),
        ];
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }
}
