<?php

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

class UnitFactory extends Factory
{
    protected $model = Unit::class;

    public function definition(): array
    {
        $type = $this->faker->randomElement(Unit::types());

        return [
            'type' => $type,
            'name' => ['fr' => 'Appartement Vue Mer', 'en' => 'Sea View Apartment'],
            'description' => ['fr' => '<p>Un appartement lumineux avec vue sur l\'océan.</p>', 'en' => '<p>A bright apartment with ocean view.</p>'],
            'amenities' => config('amenities.type_defaults.'.$type),
            'capacity' => $this->faker->numberBetween(1, 4),
            'price_per_night' => $this->faker->numberBetween(15000, 45000),
            'is_active' => true,
        ];
    }
}
