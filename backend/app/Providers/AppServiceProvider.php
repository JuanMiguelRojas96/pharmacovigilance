<?php

namespace App\Providers;

use App\Models\Alert;
use App\Models\Customer;
use App\Models\Medication;
use App\Models\Order;
use App\Models\User;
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
}
