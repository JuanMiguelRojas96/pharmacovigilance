<?php

namespace App\Providers\Database;

use Illuminate\Support\ServiceProvider;

/**
 * Migrations are grouped in one folder per module (database/migrations/{Module}).
 * Laravel only scans the root folder, so every module folder is registered here;
 * the migrator still runs every file in global filename (timestamp) order.
 */
class ModuleMigrationServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom($this->moduleMigrationPaths());
    }

    /** @return list<string> */
    private function moduleMigrationPaths(): array
    {
        return glob(database_path('migrations/*'), GLOB_ONLYDIR) ?: [];
    }
}
