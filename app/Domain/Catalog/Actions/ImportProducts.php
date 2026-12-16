<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Actions;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Billing\QuotaGuard;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\TaxRate;
use App\Domain\Tenancy\Models\Organization;
use App\Models\User;
use App\Support\Money\Currency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Import CSV du catalogue (« sku;nom;categorie;prix;taxe;disponible;description »).
 * Tout ou rien : aucune écriture si une ligne est invalide. Création ou mise
 * à jour par SKU ; catégories et taxes inconnues refusées.
 */
final readonly class ImportProducts
{
    public const array COLUMNS = ['sku', 'nom', 'categorie', 'prix', 'taxe', 'disponible', 'description'];

    public function __construct(private QuotaGuard $quotas, private RecordAudit $audit) {}

    /** @return array{created: int, updated: int, errors: list<string>} */
    public function handle(Organization $organization, string $path, User $by): array
    {
        $rows = $this->read($path);
        if (is_string($rows)) {
            return ['created' => 0, 'updated' => 0, 'errors' => [$rows]];
        }
        $categories = Category::query()->where('organization_id', $organization->id)->get()->keyBy(fn (Category $c) => Str::lower($c->name));
        $taxes = TaxRate::query()->where('organization_id', $organization->id)->get()->keyBy(fn (TaxRate $t) => Str::lower($t->name));
        $existing = Product::query()->where('organization_id', $organization->id)->whereNotNull('sku')->pluck('id', 'sku');

        $errors = [];
        $parsed = [];
        $seen = [];
        foreach ($rows as $line => $row) {
            $sku = trim($row['sku']);
            $name = trim($row['nom']);
            $category = $categories->get(Str::lower(trim($row['categorie'])));
            $taxName = Str::lower(trim($row['taxe']));
            $tax = $taxName === '' ? null : $taxes->get($taxName);
            if ($sku === '' || mb_strlen($sku) > 60) {
                $errors[] = "Ligne {$line} : SKU obligatoire (60 caractères maximum).";
            } elseif (isset($seen[$sku])) {
                $errors[] = "Ligne {$line} : SKU « {$sku} » en double dans le fichier.";
            }
            $seen[$sku] = true;
            if ($name === '' || mb_strlen($name) > 120) {
                $errors[] = "Ligne {$line} : nom obligatoire (120 caractères maximum).";
            }
            if ($category === null) {
                $errors[] = "Ligne {$line} : catégorie « {$row['categorie']} » inconnue. Créez-la d'abord.";
            }
            if ($taxName !== '' && $tax === null) {
                $errors[] = "Ligne {$line} : taxe « {$row['taxe']} » inconnue. Créez-la d'abord.";
            }
            try {
                $price = Currency::toMinor($row['prix'], $organization->default_currency);
                if ($price === null) {
                    $errors[] = "Ligne {$line} : prix obligatoire.";
                }
            } catch (\InvalidArgumentException) {
                $price = null;
                $errors[] = "Ligne {$line} : prix « {$row['prix']} » invalide.";
            }
            $available = Str::lower(trim($row['disponible']));
            if (! in_array($available, ['oui', 'non', '1', '0', ''], true)) {
                $errors[] = "Ligne {$line} : disponibilité attendue « oui » ou « non ».";
            }
            if ($category !== null && $price !== null) {
                $parsed[] = [
                    'sku' => $sku, 'name' => $name, 'category_id' => $category->id, 'tax_rate_id' => $tax?->id, 'price_minor' => $price,
                    'is_available' => in_array($available, ['oui', '1', ''], true), 'description' => trim($row['description']) ?: null,
                ];
            }
        }
        if ($errors !== []) {
            return ['created' => 0, 'updated' => 0, 'errors' => array_slice($errors, 0, 50)];
        }

        $new = count(array_filter($parsed, fn (array $p): bool => ! isset($existing[$p['sku']])));

        return DB::transaction(function () use ($organization, $parsed, $existing, $new, $by): array {
            Organization::query()->whereKey($organization->id)->lockForUpdate()->first();
            $this->quotas->ensureCanAdd($organization, 'products', $new, 'file');
            $created = 0;
            $updated = 0;
            foreach ($parsed as $p) {
                $product = isset($existing[$p['sku']]) ? Product::query()->whereKey((int) $existing[$p['sku']])->firstOrFail() : new Product;
                if (! $product->exists) {
                    $product->organization_id = $organization->id;
                    $product->currency = $organization->default_currency;
                    $created++;
                } else {
                    $updated++;
                }
                $product->fill($p)->save();
            }
            $this->audit->handle('catalog.imported', $by, $organization->id, null, ['created' => $created, 'updated' => $updated]);

            return ['created' => $created, 'updated' => $updated, 'errors' => []];
        });
    }

    /** @return array<int, array<string, string>>|string */
    private function read(string $path): array|string
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return 'Fichier illisible.';
        }
        $first = fgets($handle);
        if ($first === false) {
            return 'Fichier vide.';
        }
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first) ?? $first;
        $delimiter = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        $header = array_map(fn ($h) => Str::lower(trim((string) $h)), str_getcsv($first, $delimiter, '"', ''));
        if (array_diff(self::COLUMNS, $header) !== []) {
            return 'En-tête attendu : '.implode(';', self::COLUMNS).'.';
        }
        $rows = [];
        $line = 1;
        while (($data = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            $line++;
            if ($data === [null] || $data === ['']) {
                continue;
            }
            if ($line > 5001) {
                fclose($handle);

                return 'Fichier trop volumineux : 5 000 lignes maximum.';
            }
            $assoc = [];
            foreach (self::COLUMNS as $column) {
                $index = array_search($column, $header, true);
                $assoc[$column] = is_int($index) ? (string) ($data[$index] ?? '') : '';
            }
            $rows[$line] = $assoc;
        }
        fclose($handle);

        return $rows === [] ? 'Aucune ligne de produit dans le fichier.' : $rows;
    }
}
