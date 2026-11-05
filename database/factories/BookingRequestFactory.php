<?php

namespace Database\Factories;

use App\Models\BookingRequest;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookingRequestFactory extends Factory
{
    protected $model = BookingRequest::class;

    public function definition(): array
    {
        $checkIn = $this->faker->dateTimeBetween('+1 day', '+10 days');
        $nights = $this->faker->numberBetween(1, 5);

        return [
            'unit_id' => Unit::factory(),
            'check_in' => $checkIn->format('Y-m-d'),
            'check_out' => (clone $checkIn)->modify('+'.$nights.' days')->format('Y-m-d'),
            'guests' => $this->faker->numberBetween(1, 3),
            'name' => $this->faker->name(),
            'email' => $this->faker->safeEmail(),
            'phone' => '237'.$this->faker->numerify('6########'),
            'message' => $this->faker->optional()->sentence(),
            'status' => BookingRequest::STATUS_PENDING,
            'source' => BookingRequest::SOURCE_WEBSITE,
            'total_amount' => 20000 * $nights,
            'discount_amount' => 0,
            'deposit_amount' => 6000 * $nights,
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    /** Stay running from $startOffset to $endOffset days relative to today. */
    public function stay(int $startOffset, int $endOffset): static
    {
        return $this->state(fn () => [
            'check_in' => now()->startOfDay()->addDays($startOffset)->toDateString(),
            'check_out' => now()->startOfDay()->addDays($endOffset)->toDateString(),
        ]);
    }
}
