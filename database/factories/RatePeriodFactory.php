<?php

namespace Database\Factories;

use App\Models\RatePeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

class RatePeriodFactory extends Factory
{
    protected $model = RatePeriod::class;

    public function definition(): array
    {
        return [
            'name' => 'Haute saison',
            'unit_id' => null,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-31',
            'mode' => RatePeriod::MODE_PERCENT,
            'value' => 20,
            'min_nights' => null,
            'is_active' => true,
        ];
    }
}
