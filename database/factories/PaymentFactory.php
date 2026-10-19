<?php

namespace Database\Factories;

use App\Models\BookingRequest;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'booking_request_id' => BookingRequest::factory(),
            'type' => Payment::TYPE_PAYMENT,
            'amount' => 10000,
            'method' => 'cash',
            'paid_at' => now()->toDateString(),
        ];
    }

    public function refund(): static
    {
        return $this->state(fn () => ['type' => Payment::TYPE_REFUND]);
    }
}
