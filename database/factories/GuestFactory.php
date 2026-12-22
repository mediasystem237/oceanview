<?php

namespace Database\Factories;

use App\Models\Guest;
use Illuminate\Database\Eloquent\Factories\Factory;

class GuestFactory extends Factory
{
    protected $model = Guest::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'phone' => '237'.$this->faker->numerify('6########'),
            'email' => $this->faker->safeEmail(),
        ];
    }
}
