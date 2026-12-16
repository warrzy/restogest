<?php

declare(strict_types=1);

use App\Domain\Billing\Enums\BillingCycle;
use App\Domain\Billing\Models\Plan;
use App\Domain\Billing\SubscriptionManager;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\OptionGroup;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\TaxRate;
use App\Domain\Identity\Enums\RoleKey;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

function catalogSetup(array $t): array
{
    test()->actingAs($t['owner'])->post('/app/catalogue/categories', ['name' => 'Plats', 'color' => 'emerald'])->assertSessionHasNoErrors();
    test()->actingAs($t['owner'])->post('/app/catalogue/taxes', ['name' => 'TVA 18', 'rate' => '18', 'is_default' => true])->assertSessionHasNoErrors();
    test()->actingAs($t['owner'])->post('/app/catalogue/supplements', ['name' => 'Accompagnement', 'min_select' => 0, 'max_select' => 2, 'options' => [['name' => 'Alloco', 'price' => '500'], ['name' => 'Attiéké', 'price' => '']]])->assertSessionHasNoErrors();

    return [
        'category' => Category::query()->where('organization_id', $t['organization']->id)->firstOrFail(),
        'tax' => TaxRate::query()->where('organization_id', $t['organization']->id)->firstOrFail(),
        'group' => OptionGroup::query()->where('organization_id', $t['organization']->id)->firstOrFail(),
    ];
}

it('crée un produit avec variantes, taxe et suppléments, montants en entiers', function (): void {
    $t = tenant();
    $c = catalogSetup($t);
    expect($c['tax']->rate_bp)->toBe(1800)->and($c['tax']->label())->toBe('18 %')
        ->and($c['group']->options()->pluck('price_delta_minor')->all())->toBe([500, 0]);

    $this->actingAs($t['owner'])->post('/app/catalogue/produits', [
        'name' => 'Poulet braisé', 'sku' => 'PB-01', 'category' => $c['category']->ulid, 'tax_rate' => $c['tax']->ulid, 'price' => '3 500',
        'is_available' => true, 'variants' => [['name' => 'Demi', 'price' => '3500'], ['name' => 'Entier', 'price' => '6000']], 'option_groups' => [$c['group']->ulid],
    ])->assertSessionHasNoErrors()->assertRedirect('/app/catalogue');

    $product = Product::query()->with(['variants', 'optionGroups'])->firstOrFail();
    expect($product->price_minor)->toBe(3500)->and($product->currency)->toBe($t['organization']->default_currency)
        ->and($product->variants->pluck('price_minor')->all())->toBe([3500, 6000])
        ->and($product->optionGroups)->toHaveCount(1);

    $this->actingAs($t['owner'])->get('/app/catalogue')->assertInertia(fn (Assert $p) => $p->component('app/catalog/Index')
        ->where('products.data.0.name', 'Poulet braisé')->where('products.data.0.variants_count', 2));
});

it('isole strictement le catalogue entre organisations', function (): void {
    $a = tenant('Alpha');
    $b = tenant('Beta');
    $ca = catalogSetup($a);
    $this->actingAs($a['owner'])->post('/app/catalogue/produits', ['name' => 'Secret Alpha', 'category' => $ca['category']->ulid, 'price' => '1000'])->assertSessionHasNoErrors();
    $product = Product::query()->firstOrFail();

    $this->actingAs($b['owner'])->get('/app/catalogue')->assertInertia(fn (Assert $p) => $p->where('products.total', 0)->where('categories', []));
    $this->actingAs($b['owner'])->get("/app/catalogue/produits/{$product->ulid}")->assertNotFound();
    $this->actingAs($b['owner'])->put("/app/catalogue/produits/{$product->ulid}", ['name' => 'Piraté', 'category' => $ca['category']->ulid, 'price' => '1'])->assertNotFound();
    $this->actingAs($b['owner'])->delete("/app/catalogue/categories/{$ca['category']->ulid}")->assertNotFound();
    $this->actingAs($b['owner'])->put("/app/catalogue/taxes/{$ca['tax']->ulid}", ['name' => 'X', 'rate' => '0'])->assertNotFound();

    // Référence croisée refusée : la catégorie d'Alpha n'existe pas pour Beta.
    $this->actingAs($b['owner'])->post('/app/catalogue/produits', ['name' => 'Intrus', 'category' => $ca['category']->ulid, 'price' => '1000'])
        ->assertSessionHasErrors('category');
    $this->actingAs($b['owner'])->get('/app/catalogue/export')->assertOk();
    expect($this->actingAs($b['owner'])->get('/app/catalogue/export')->streamedContent())->not->toContain('Secret Alpha');
    expect($product->fresh()?->name)->toBe('Secret Alpha');
});

it('réserve la gestion aux rôles autorisés et la fiscalité aux rôles financiers', function (): void {
    $t = tenant();
    catalogSetup($t);
    $cashier = member($t['organization'], null, RoleKey::Cashier, [$t['establishments'][0]])->user;
    $accountant = member($t['organization'], null, RoleKey::Accountant)->user;

    $this->actingAs($cashier)->get('/app/catalogue')->assertOk();
    $this->actingAs($cashier)->get('/app/catalogue/produits/nouveau')->assertForbidden();
    $this->actingAs($cashier)->post('/app/catalogue/categories', ['name' => 'X', 'color' => 'gold'])->assertForbidden();
    $this->actingAs($cashier)->post('/app/catalogue/taxes', ['name' => 'X', 'rate' => '5'])->assertForbidden();
    $this->actingAs($accountant)->post('/app/catalogue/taxes', ['name' => 'Taux réduit', 'rate' => '5,5'])->assertSessionHasNoErrors();
    expect(TaxRate::query()->where('name', 'Taux réduit')->value('rate_bp'))->toBe(550);
    $this->actingAs($accountant)->post('/app/catalogue/categories', ['name' => 'Y', 'color' => 'gold'])->assertForbidden();
});

it('applique le quota de produits à la création et à l\'import, sans rien supprimer', function (): void {
    $t = tenant();
    $c = catalogSetup($t);
    $plan = Plan::query()->where('code', 'decouverte')->firstOrFail();
    $plan->forceFill(['max_products' => 2])->save();
    app(SubscriptionManager::class)->assign($t['organization'], $plan->fresh(), BillingCycle::Free, 0);

    foreach (['A', 'B'] as $name) {
        $this->actingAs($t['owner'])->post('/app/catalogue/produits', ['name' => $name, 'category' => $c['category']->ulid, 'price' => '100'])->assertSessionHasNoErrors();
    }
    $this->actingAs($t['owner'])->post('/app/catalogue/produits', ['name' => 'C', 'category' => $c['category']->ulid, 'price' => '100'])->assertSessionHasErrors('name');

    $csv = "sku;nom;categorie;prix;taxe;disponible;description\nX1;Produit X;Plats;100;;oui;\n";
    $this->actingAs($t['owner'])->post('/app/catalogue/import', ['file' => UploadedFile::fake()->createWithContent('c.csv', $csv)])
        ->assertSessionHas('import_errors');
    expect(Product::query()->count())->toBe(2);
});

it('importe tout ou rien et met à jour par SKU', function (): void {
    $t = tenant();
    catalogSetup($t);
    $bad = "\u{FEFF}sku;nom;categorie;prix;taxe;disponible;description\nB1;Bissap;Plats;500;TVA 18;oui;Jus\nB2;Inconnu;Desserts;abc;TVA 99;peut-être;\n";
    $this->actingAs($t['owner'])->post('/app/catalogue/import', ['file' => UploadedFile::fake()->createWithContent('c.csv', $bad)])
        ->assertSessionHas('import_errors', fn (array $e) => count($e) === 4 && str_contains($e[0], 'Ligne 3'));
    expect(Product::query()->count())->toBe(0);

    $good = "sku;nom;categorie;prix;taxe;disponible;description\nB1;Bissap;Plats;500;TVA 18;oui;Jus\nB2;Gingembre;plats;600;;non;\n";
    $this->actingAs($t['owner'])->post('/app/catalogue/import', ['file' => UploadedFile::fake()->createWithContent('c.csv', $good)])->assertSessionHas('success');
    $this->actingAs($t['owner'])->post('/app/catalogue/import', ['file' => UploadedFile::fake()->createWithContent('c.csv', str_replace(';500;', ';550;', $good))])
        ->assertSessionHas('success', fn ($m) => str_contains($m, '0 produit(s) créé(s), 2 mis à jour'));
    expect(Product::query()->where('sku', 'B1')->value('price_minor'))->toBe(550)
        ->and(Product::query()->where('sku', 'B2')->value('is_available'))->toBeFalse();

    $export = $this->actingAs($t['owner'])->get('/app/catalogue/export')->streamedContent();
    expect($export)->toContain('sku;nom;categorie;prix;taxe;disponible;description')->toContain('B1;Bissap;Plats;550;"TVA 18";oui;Jus');
});

it('protège les catégories et taxes utilisées', function (): void {
    $t = tenant();
    $c = catalogSetup($t);
    $this->actingAs($t['owner'])->post('/app/catalogue/produits', ['name' => 'Riz gras', 'category' => $c['category']->ulid, 'tax_rate' => $c['tax']->ulid, 'price' => '1500']);
    $this->actingAs($t['owner'])->delete("/app/catalogue/categories/{$c['category']->ulid}")->assertSessionHas('error');
    $this->actingAs($t['owner'])->delete("/app/catalogue/taxes/{$c['tax']->ulid}")->assertSessionHas('error');
    expect(Category::query()->count())->toBe(1)->and(TaxRate::query()->count())->toBe(1);
    $this->actingAs($t['owner'])->post('/app/catalogue/taxes', ['name' => 'Trop', 'rate' => '150'])->assertSessionHasErrors('rate');
});
