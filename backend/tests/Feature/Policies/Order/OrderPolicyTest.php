<?php

namespace Tests\Feature\Policies\Order;

use App\Enums\User\RoleCode;
use App\Models\Order\Order;
use App\Models\User\Role;
use App\Models\User\User;
use App\Policies\Order\OrderPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class OrderPolicyTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{RoleCode, bool}> */
    public static function roles(): array
    {
        return [
            'admin' => [RoleCode::Admin, true],
            'pharmacist' => [RoleCode::Pharmacist, true],
            'viewer' => [RoleCode::Viewer, false],
        ];
    }

    #[Test]
    #[TestDox('Is the policy Laravel discovers for the Order model')]
    public function shouldBeDiscoveredForTheOrderModel(): void
    {
        $policy = Gate::getPolicyFor(Order::class);

        $this->assertInstanceOf(OrderPolicy::class, $policy);
    }

    #[Test]
    #[DataProvider('roles')]
    #[TestDox('Lets a user with the $role role export orders to CSV: $allowed')]
    public function shouldAllowExportingOnlyToRecallOperators(RoleCode $role, bool $allowed): void
    {
        $user = User::factory()->create(['role_id' => Role::idFor($role)]);

        $canExport = $user->can('export', Order::class);

        $this->assertSame($allowed, $canExport);
    }
}
