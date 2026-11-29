<?php

namespace Database\Factories\Order;

use App\Models\Medication\Medication;
use App\Models\Order\Order;
use App\Models\Order\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'medication_id' => Medication::factory(),
            'quantity' => fake()->numberBetween(1, 3),
            'unit_price' => fake()->randomFloat(2, 20, 400),
        ];
    }
}
