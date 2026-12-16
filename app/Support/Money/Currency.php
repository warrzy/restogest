<?php

declare(strict_types=1);

namespace App\Support\Money;

/** Exposant (nombre de décimales) des devises ISO 4217 utilisées. */
final class Currency
{
    private const array EXPONENTS = ['XOF' => 0, 'XAF' => 0, 'GNF' => 0, 'EUR' => 2, 'USD' => 2, 'MAD' => 2, 'GHS' => 2, 'NGN' => 2];

    public static function exponent(string $currency): int
    {
        return self::EXPONENTS[strtoupper($currency)] ?? 2;
    }

    /** @return list<string> */
    public static function supported(): array
    {
        return array_keys(self::EXPONENTS);
    }

    /**
     * Convertit une saisie en unités principales (« 15000 », « 12,50 », « 1 500 »)
     * en entier d'unités mineures, sans aucun calcul flottant. Null si vide.
     */
    public static function toMinor(?string $input, string $currency): ?int
    {
        $raw = str_replace([' ', "\u{00A0}", "\u{202F}"], '', trim((string) $input));
        if ($raw === '') {
            return null;
        }
        $raw = str_replace(',', '.', $raw);
        $exponent = self::exponent($currency);
        $pattern = $exponent === 0 ? '/^\d{1,13}$/' : '/^\d{1,13}(\.\d{1,'.$exponent.'})?$/';
        if (preg_match($pattern, $raw) !== 1) {
            throw new \InvalidArgumentException('Montant invalide.');
        }
        [$units, $decimals] = array_pad(explode('.', $raw, 2), 2, '');

        return (int) ($units.str_pad($decimals, $exponent, '0'));
    }

    /** Représentation éditable (unités principales) d'un montant mineur. */
    public static function toInput(?int $minor, string $currency): string
    {
        if ($minor === null) {
            return '';
        }
        $exponent = self::exponent($currency);
        if ($exponent === 0) {
            return (string) $minor;
        }
        $padded = str_pad((string) $minor, $exponent + 1, '0', STR_PAD_LEFT);

        return substr($padded, 0, -$exponent).','.substr($padded, -$exponent);
    }
}
