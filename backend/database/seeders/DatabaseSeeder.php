<?php

namespace Database\Seeders;

use App\Models\User\User;
use Database\Seeders\Alert\AlertSeeder;
use Database\Seeders\AuditLog\AuditLogSeeder;
use Database\Seeders\Customer\CustomerSeeder;
use Database\Seeders\Medication\MedicationSeeder;
use Database\Seeders\Order\OrderSeeder;
use Database\Seeders\User\UserSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Idempotent: safe to run on every container start.
     */
    public function run(): void
    {
        if (User::query()->exists()) {
            $this->command?->info('Database already seeded, skipping.');

            return;
        }

        // Fixed seed: every run produces the same demo data.
        fake()->seed(951357);

        // Order follows the foreign keys: each seeder reads from the database
        // what earlier ones created, instead of receiving it as a parameter.
        $this->call([
            UserSeeder::class,
            MedicationSeeder::class,
            CustomerSeeder::class,
            OrderSeeder::class,
            AlertSeeder::class,
            AuditLogSeeder::class,
        ]);
    }
}
