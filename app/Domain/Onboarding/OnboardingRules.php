<?php

declare(strict_types=1);

namespace App\Domain\Onboarding;

use App\Domain\Tenancy\Enums\EstablishmentType;
use App\Rules\InternationalPhone;
use App\Support\Media\PrivateMedia;
use App\Support\Reference\Reference;
use Illuminate\Validation\Rule;

/** Règles de validation des étapes, partagées avec les formulaires de gestion. */
final class OnboardingRules
{
    /** @return array<string, mixed> */
    public static function organization(bool $withLogo = true): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'legal_name' => ['nullable', 'string', 'max:200'],
            'country_code' => ['required', Rule::in(Reference::countryCodes())],
            'city' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', new InternationalPhone],
            'email' => ['required', 'email', 'max:255'],
            ...($withLogo ? ['logo' => ['nullable', ...PrivateMedia::IMAGE_RULES]] : []),
        ];
    }

    /** @return array<string, mixed> */
    public static function establishment(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(EstablishmentType::class)],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'country_code' => ['required', Rule::in(Reference::countryCodes())],
            'currency' => ['required', Rule::in(Reference::currencyCodes())],
            'timezone' => ['required', 'timezone:all'],
            'locale' => ['required', Rule::in(Reference::localeCodes())],
        ];
    }

    /** @return array<string, mixed> */
    public static function configuration(): array
    {
        return [
            'offers_dine_in' => ['boolean'],
            'offers_takeaway' => ['boolean'],
            'offers_delivery' => ['boolean'],
            'uses_table_management' => ['boolean'],
            'uses_inventory' => ['boolean'],
            'price_display' => ['required', Rule::in(['ttc', 'ht'])],
        ];
    }
}
