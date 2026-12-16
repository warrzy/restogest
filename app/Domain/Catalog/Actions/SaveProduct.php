<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Billing\QuotaGuard;
use App\Domain\Catalog\Models\OptionGroup;
use App\Domain\Catalog\Models\Product;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Création ou mise à jour d'un produit, de ses variantes et de ses groupes de
 * suppléments. Toutes les références sont résolues dans l'organisation.
 */
final readonly class SaveProduct
{
    public function __construct(private QuotaGuard $quotas, private RecordAudit $audit) {}

    /**
     * @param  array{name: string, description: ?string, sku: ?string, category_id: int, tax_rate_id: ?int, price_minor: int, is_available: bool, sort_order: int}  $data
     * @param  list<array{name: string, price_minor: int}>  $variants
     * @param  list<string>  $optionGroupUlids
     */
    public function handle(Organization $organization, ?Product $product, array $data, array $variants, array $optionGroupUlids, User $by): Product
    {
        return DB::transaction(function () use ($organization, $product, $data, $variants, $optionGroupUlids, $by): Product {
            $creating = $product === null;
            if ($creating) {
                Organization::query()->whereKey($organization->id)->lockForUpdate()->first();
                $this->quotas->ensureCanAdd($organization, 'products', 1, 'name');
                $product = new Product;
                $product->organization_id = $organization->id;
                $product->currency = $organization->default_currency;
            }
            $product->fill($data)->save();

            $product->variants()->delete();
            foreach ($variants as $i => $variant) {
                $product->variants()->create(['organization_id' => $organization->id, 'name' => $variant['name'], 'price_minor' => $variant['price_minor'], 'sort_order' => $i]);
            }

            $groups = OptionGroup::query()->where('organization_id', $organization->id)->whereIn('ulid', $optionGroupUlids)->pluck('id', 'ulid');
            $sync = [];
            foreach ($optionGroupUlids as $i => $ulid) {
                if (isset($groups[$ulid])) {
                    $sync[(int) $groups[$ulid]] = ['organization_id' => $organization->id, 'sort_order' => $i];
                }
            }
            $product->optionGroups()->sync($sync);

            $this->audit->handle($creating ? 'catalog.product_created' : 'catalog.product_updated', $by, $organization->id, $product, ['name' => $product->name]);

            return $product;
        });
    }
}
