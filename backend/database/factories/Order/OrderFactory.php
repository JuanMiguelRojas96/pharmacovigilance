<?php

namespace Database\Factories\Order;

use App\Models\Customer\Customer;
use App\Models\Order\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'purchase_date' => fake()->dateTimeBetween('-90 days', 'now'),
        ];
    }

    public function purchasedDaysAgo(int $days): static
    {
        return $this->state(fn () => ['purchase_date' => now()->subDays($days)]);
    }
}
