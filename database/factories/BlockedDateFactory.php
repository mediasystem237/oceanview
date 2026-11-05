<?php

namespace Database\Factories;

use App\Models\BlockedDate;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

class BlockedDateFactory extends Factory
{
    protected $model = BlockedDate::class;

    public function definition(): array
    {
        $start = $this->faker->dateTimeBetween('+1 day', '+10 days');

        return [
            'unit_id' => Unit::factory(),
            'start_date' => $start->format('Y-m-d'),
            'end_date' => (clone $start)->modify('+2 days')->format('Y-m-d'),
            'reason' => $this->faker->optional()->sentence(3),
        ];
    }
}
