<?php

declare(strict_types=1);

namespace App\Support\Reference;

/**
 * Données de référence des formulaires (pays, indicatifs, devises, langues).
 * Liste volontairement limitée aux marchés cibles ; extensible.
 */
final class Reference
{
    /** code ISO => [nom, indicatif, devise usuelle, fuseau usuel] */
    private const array COUNTRIES = [
        'BF' => ['Burkina Faso', '+226', 'XOF', 'Africa/Ouagadougou'],
        'BJ' => ['Bénin', '+229', 'XOF', 'Africa/Porto-Novo'],
        'CI' => ["Côte d'Ivoire", '+225', 'XOF', 'Africa/Abidjan'],
        'GW' => ['Guinée-Bissau', '+245', 'XOF', 'Africa/Bissau'],
        'ML' => ['Mali', '+223', 'XOF', 'Africa/Bamako'],
        'NE' => ['Niger', '+227', 'XOF', 'Africa/Niamey'],
        'SN' => ['Sénégal', '+221', 'XOF', 'Africa/Dakar'],
        'TG' => ['Togo', '+228', 'XOF', 'Africa/Lome'],
        'CM' => ['Cameroun', '+237', 'XAF', 'Africa/Douala'],
        'GA' => ['Gabon', '+241', 'XAF', 'Africa/Libreville'],
        'CG' => ['Congo', '+242', 'XAF', 'Africa/Brazzaville'],
        'TD' => ['Tchad', '+235', 'XAF', 'Africa/Ndjamena'],
        'CF' => ['République centrafricaine', '+236', 'XAF', 'Africa/Bangui'],
        'GN' => ['Guinée', '+224', 'GNF', 'Africa/Conakry'],
        'GH' => ['Ghana', '+233', 'GHS', 'Africa/Accra'],
        'NG' => ['Nigeria', '+234', 'NGN', 'Africa/Lagos'],
        'MA' => ['Maroc', '+212', 'MAD', 'Africa/Casablanca'],
        'CD' => ['République démocratique du Congo', '+243', 'CDF', 'Africa/Kinshasa'],
        'FR' => ['France', '+33', 'EUR', 'Europe/Paris'],
        'BE' => ['Belgique', '+32', 'EUR', 'Europe/Brussels'],
        'CH' => ['Suisse', '+41', 'CHF', 'Europe/Zurich'],
        'CA' => ['Canada', '+1', 'CAD', 'America/Toronto'],
    ];

    private const array CURRENCIES = [
        'XOF' => 'Franc CFA (BCEAO) — XOF',
        'XAF' => 'Franc CFA (BEAC) — XAF',
        'GNF' => 'Franc guinéen — GNF',
        'GHS' => 'Cedi ghanéen — GHS',
        'NGN' => 'Naira — NGN',
        'MAD' => 'Dirham marocain — MAD',
        'CDF' => 'Franc congolais — CDF',
        'EUR' => 'Euro — EUR',
        'CHF' => 'Franc suisse — CHF',
        'CAD' => 'Dollar canadien — CAD',
        'USD' => 'Dollar américain — USD',
    ];

    private const array LOCALES = ['fr' => 'Français', 'en' => 'English'];

    /** @return list<string> */
    public static function countryCodes(): array
    {
        return array_keys(self::COUNTRIES);
    }

    /** @return list<string> */
    public static function currencyCodes(): array
    {
        return array_keys(self::CURRENCIES);
    }

    /** @return list<string> */
    public static function localeCodes(): array
    {
        return array_keys(self::LOCALES);
    }

    public static function countryName(string $code): string
    {
        return self::COUNTRIES[$code][0] ?? $code;
    }

    /**
     * Options pour le frontend.
     *
     * @return array{countries: list<array{value: string, label: string, dialCode: string, currency: string, timezone: string}>, currencies: list<array{value: string, label: string}>, locales: list<array{value: string, label: string}>, timezones: list<string>}
     */
    public static function forForms(): array
    {
        $countries = [];
        foreach (self::COUNTRIES as $code => [$name, $dial, $currency, $timezone]) {
            $countries[] = ['value' => $code, 'label' => $name, 'dialCode' => $dial, 'currency' => $currency, 'timezone' => $timezone];
        }
        usort($countries, fn (array $a, array $b): int => strcmp($a['label'], $b['label']));

        $currencies = [];
        foreach (self::CURRENCIES as $code => $label) {
            $currencies[] = ['value' => $code, 'label' => $label];
        }
        $locales = [];
        foreach (self::LOCALES as $code => $label) {
            $locales[] = ['value' => $code, 'label' => $label];
        }

        return [
            'countries' => $countries,
            'currencies' => $currencies,
            'locales' => $locales,
            'timezones' => \DateTimeZone::listIdentifiers(),
        ];
    }
}
