<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    private const CUSTOMERS = 40;

    public function run(): void
    {
        Customer::factory()->count(self::CUSTOMERS)->create();
    }
}
