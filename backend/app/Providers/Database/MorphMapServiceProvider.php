<?php

namespace App\Providers\Database;

use App\Models\Alert\Alert;
use App\Models\Customer\Customer;
use App\Models\Medication\Medication;
use App\Models\Order\Order;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * Stable aliases stored in polymorphic columns (audit_logs.auditable_type)
 * instead of class names, so moving or renaming a model never breaks
 * historical rows. "enforce" rejects any model missing from the map.
 */
class MorphMapServiceProvider extends ServiceProvider
{
    private const MORPH_MAP = [
        'alert' => Alert::class,
        'customer' => Customer::class,
        'medication' => Medication::class,
        'order' => Order::class,
        'user' => User::class,
    ];

    public function boot(): void
    {
        Relation::enforceMorphMap(self::MORPH_MAP);
    }
}
