<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Numéro au format international E.164 : « + », indicatif pays, 7 à 15 chiffres.
 * Les espaces, points et tirets sont tolérés à la saisie (voir normalize()).
 */
final class InternationalPhone implements ValidationRule
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return preg_replace('/[\s.\-()]/', '', $value);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^\+[1-9]\d{6,14}$/', (string) self::normalize($value)) !== 1) {
            $fail('Le :attribute doit être au format international, par exemple +226 70 12 34 56.');
        }
    }
}
