<?php

namespace App\Providers;

use App\Models\Alert\Alert;
use App\Models\Customer\Customer;
use App\Models\Medication\Medication;
use App\Models\Order\Order;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerModuleMigrations();

        // Stable aliases stored in audit_logs.auditable_type instead of class
        // names, so renaming a class never breaks historical audit rows.
        Relation::enforceMorphMap([
            'alert' => Alert::class,
            'customer' => Customer::class,
            'medication' => Medication::class,
            'order' => Order::class,
            'user' => User::class,
        ]);
    }

    /**
     * Migrations are grouped in one folder per module (database/migrations/{Module}).
     * Laravel only scans the root folder, so each module folder is registered here;
     * the migrator still runs every file in global filename (timestamp) order.
     */
    private function registerModuleMigrations(): void
    {
        $this->loadMigrationsFrom(glob(database_path('migrations/*'), GLOB_ONLYDIR) ?: []);
    }
}
