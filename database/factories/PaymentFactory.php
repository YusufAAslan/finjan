<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'method' => PaymentMethod::Cash,
            'status' => PaymentStatus::Pending,
            'amount' => fake()->randomFloat(2, 10, 500),
            'refunded_amount' => 0,
            'paid_at' => null,
            'provider' => null,
            'transaction_id' => null,
            'metadata' => null,
        ];
    }
}
