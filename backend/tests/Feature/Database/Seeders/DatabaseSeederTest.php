<?php

namespace Tests\Feature\Database\Seeders;

use App\Enums\User\RoleCode;
use App\Models\Alert\Alert;
use App\Models\Order\Order;
use App\Models\User\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\Medication\MedicationSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestDox('Seeds exactly one active demo user per role')]
    public function shouldSeedOneActiveUserPerRole(): void
    {
        $this->seed(DatabaseSeeder::class);

        $roles = User::query()->with('role')->get()->map(fn (User $user) => $user->role->code);

        $this->assertEqualsCanonicalizing(RoleCode::cases(), $roles->all());
        $this->assertFalse(User::query()->where('is_active', false)->exists());
    }

    #[Test]
    #[TestDox('Seeds recalled-lot purchases both inside and outside the default 30-day window')]
    public function shouldSeedRecalledLotOrdersInsideAndOutsideTheDefaultWindow(): void
    {
        $this->seed(DatabaseSeeder::class);

        $recalledOrders = Order::query()->whereHas(
            'medications',
            fn (Builder $query) => $query->where('lot_number', MedicationSeeder::RECALLED_LOT),
        );

        $insideWindow = (clone $recalledOrders)->where('purchase_date', '>=', now()->subDays(30))->count();
        $outsideWindow = (clone $recalledOrders)->where('purchase_date', '<', now()->subDays(30))->count();

        $this->assertGreaterThan(0, $insideWindow);
        $this->assertGreaterThan(0, $outsideWindow);
    }

    #[Test]
    #[TestDox('Seeds previous alerts only for the recalled lot')]
    public function shouldSeedAlertsOnlyForTheRecalledLot(): void
    {
        $this->seed(DatabaseSeeder::class);

        $lots = Alert::query()->with('medication')->get()->pluck('medication.lot_number')->unique();

        $this->assertSame([MedicationSeeder::RECALLED_LOT], $lots->values()->all());
    }

    #[Test]
    #[TestDox('Does not duplicate data when the seeder runs twice (idempotent)')]
    public function shouldNotDuplicateDataWhenRunTwice(): void
    {
        $this->seed(DatabaseSeeder::class);
        $ordersAfterFirstRun = Order::query()->count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($ordersAfterFirstRun, Order::query()->count());
        $this->assertSame(count(RoleCode::cases()), User::query()->count());
    }
}
