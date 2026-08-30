<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'employee_id' => User::factory()->state(['role' => 'staff']),
            'customer_id' => null,
            'status' => OrderStatus::Pending,
            'subtotal' => 0,
            'discount_amount' => 0,
            'refunded_amount' => 0,
            'completed_at' => null,
        ];
    }
}
