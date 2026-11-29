<?php

namespace Tests\Feature\Database\Schema\Customer;

use App\Models\Customer\Customer;
use App\Models\Order\Order;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class CustomerSchemaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestDox('Rejects two customers with the same email')]
    public function shouldRejectADuplicatedEmail(): void
    {
        Customer::factory()->create(['email' => 'ana@example.com']);

        $this->expectException(QueryException::class);

        Customer::factory()->create(['email' => 'ana@example.com']);
    }

    #[Test]
    #[TestDox('Prevents deleting a customer who has orders (restrict)')]
    public function shouldPreventDeletingACustomerWithOrders(): void
    {
        $order = Order::factory()->create();

        $this->expectException(QueryException::class);

        $order->customer->delete();
    }
}
