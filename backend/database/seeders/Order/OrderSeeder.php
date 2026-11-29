<?php

namespace Database\Seeders\Order;

use App\Models\Customer\Customer;
use App\Models\Medication\Medication;
use App\Models\Order\Order;
use Database\Seeders\Medication\MedicationSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Orders together with their items: an order and its lines are one unit
 * (an order without items does not exist), so they are seeded together.
 *
 * Dates are relative to today so the default "last 30 days" search always
 * has results, and some recalled purchases fall outside that window.
 */
class OrderSeeder extends Seeder
{
    private const REGULAR_ORDERS = 120;

    private const RECALLED_RECENT_ORDERS = 22;

    private const RECALLED_OLDER_ORDERS = 8;

    /** @var Collection<int, Customer> */
    private Collection $customers;

    /** @var Collection<int, Medication> */
    private Collection $otherMedications;

    private Medication $recalled;

    public function run(): void
    {
        $this->customers = Customer::all();
        $this->recalled = Medication::query()->where('lot_number', MedicationSeeder::RECALLED_LOT)->firstOrFail();
        $this->otherMedications = Medication::query()->whereKeyNot($this->recalled->id)->get();

        $this->createOrders(self::REGULAR_ORDERS, includeRecalled: false, minDaysAgo: 1, maxDaysAgo: 90);
        $this->createOrders(self::RECALLED_RECENT_ORDERS, includeRecalled: true, minDaysAgo: 0, maxDaysAgo: 29);
        $this->createOrders(self::RECALLED_OLDER_ORDERS, includeRecalled: true, minDaysAgo: 31, maxDaysAgo: 90);
    }

    private function createOrders(int $count, bool $includeRecalled, int $minDaysAgo, int $maxDaysAgo): void
    {
        for ($i = 0; $i < $count; $i++) {
            $order = Order::query()->create([
                'customer_id' => $this->customers->random()->id,
                'purchase_date' => now()
                    ->subDays(fake()->numberBetween($minDaysAgo, $maxDaysAgo))
                    ->setTime(fake()->numberBetween(8, 19), fake()->numberBetween(0, 59)),
            ]);

            foreach ($this->pickMedications($includeRecalled) as $medication) {
                $order->items()->create([
                    'medication_id' => $medication->id,
                    'quantity' => fake()->numberBetween(1, 3),
                    'unit_price' => fake()->randomFloat(2, 40, 350),
                ]);
            }
        }
    }

    /**
     * 1 to 3 distinct medications; the recalled one is always included when asked.
     *
     * @return Collection<int, Medication>
     */
    private function pickMedications(bool $includeRecalled): Collection
    {
        $others = $this->otherMedications->random(fake()->numberBetween($includeRecalled ? 0 : 1, 2));

        return $includeRecalled ? $others->push($this->recalled) : $others;
    }
}
