<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Enums;

enum EstablishmentType: string
{
    case Restaurant = 'restaurant';
    case Maquis = 'maquis';
    case Bar = 'bar';
    case Cafe = 'cafe';
    case FastFood = 'fast_food';
    case Pizzeria = 'pizzeria';
    case Bakery = 'bakery';
    case IceCream = 'ice_cream';
    case Grill = 'grill';
    case HotelRestaurant = 'hotel_restaurant';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Restaurant => 'Restaurant',
            self::Maquis => 'Maquis',
            self::Bar => 'Bar',
            self::Cafe => 'Café',
            self::FastFood => 'Fast-food',
            self::Pizzeria => 'Pizzeria',
            self::Bakery => 'Boulangerie',
            self::IceCream => 'Glacier',
            self::Grill => 'Grillade',
            self::HotelRestaurant => 'Hôtel-restaurant',
            self::Other => 'Autre',
        };
    }

    /** @return list<array{value: string, label: string}> */
    public static function options(): array
    {
        return array_map(fn (self $t): array => ['value' => $t->value, 'label' => $t->label()], self::cases());
    }
}
