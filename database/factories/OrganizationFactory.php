<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Tenancy\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Organization>
 */
final class OrganizationFactory extends Factory
{
    protected $model = Organization::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'legal_name' => null,
            'country_code' => 'BF',
            'city' => 'Ouagadougou',
            'address' => fake()->streetAddress(),
            'phone' => '+226 25 '.fake()->numerify('## ## ##'),
            'email' => fake()->unique()->companyEmail(),
            'default_currency' => 'XOF',
            'default_timezone' => 'Africa/Ouagadougou',
            'default_locale' => 'fr',
            'regulatory' => [],
        ];
    }
}
