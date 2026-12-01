<?php

use App\Providers\Database\ModuleMigrationServiceProvider;
use App\Providers\Database\MorphMapServiceProvider;
use App\Providers\Http\RateLimitServiceProvider;
use App\Providers\Service\AuditServiceProvider;

/*
 * One provider per responsibility, grouped by layer (app/Providers/{Layer}/).
 * Laravel boots them in this order.
 */
return [
    ModuleMigrationServiceProvider::class,
    MorphMapServiceProvider::class,
    RateLimitServiceProvider::class,
    AuditServiceProvider::class,
];
