<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Tenancy\Enums\EstablishmentType;
use App\Domain\Tenancy\Models\Establishment;
use App\Domain\Tenancy\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Establishment>
 */
final class EstablishmentFactory extends Factory
{
    protected $model = Establishment::class;

    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => 'Établissement '.fake()->unique()->city(),
            'type' => EstablishmentType::Restaurant,
            'address' => fake()->streetAddress(),
            'city' => 'Ouagadougou',
            'country_code' => 'BF',
            'currency' => 'XOF',
            'timezone' => 'Africa/Ouagadougou',
            'locale' => 'fr',
            'offers_dine_in' => true,
            'offers_takeaway' => true,
            'offers_delivery' => false,
            'uses_table_management' => true,
            'uses_inventory' => false,
            'price_display' => 'ttc',
        ];
    }

    public function inactive(): static
    {
        return $this->afterCreating(function (Establishment $establishment): void {
            $establishment->forceFill(['is_active' => false])->save();
        });
    }
}
