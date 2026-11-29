<?php

namespace Tests\Feature\Database\Schema\Alert;

use App\Models\Alert\Alert;
use App\Models\Customer\Customer;
use App\Models\Order\Order;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class AlertSchemaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestDox('Rejects an alert whose customer does not own the order (composite FK)')]
    public function shouldRejectAlertWhoseCustomerDoesNotOwnTheOrder(): void
    {
        $order = Order::factory()->create();
        $otherCustomer = Customer::factory()->create();

        $this->expectException(QueryException::class);

        Alert::factory()->create([
            'order_id' => $order->id,
            'customer_id' => $otherCustomer->id,
        ]);
    }

    #[Test]
    #[TestDox('Accepts an alert linked to the customer who owns the order')]
    public function shouldAcceptAlertForTheOrderOwnCustomer(): void
    {
        $order = Order::factory()->create();

        $alert = Alert::factory()->create(['order_id' => $order->id]);

        $this->assertSame($order->customer_id, $alert->customer_id);
    }

    #[Test]
    #[TestDox('Allows re-sending: several alerts for the same order and medication')]
    public function shouldAllowSeveralAlertsForTheSameOrderAndMedication(): void
    {
        $first = Alert::factory()->create();

        Alert::factory()->create([
            'order_id' => $first->order_id,
            'medication_id' => $first->medication_id,
        ]);

        $this->assertSame(2, Alert::query()->where('order_id', $first->order_id)->count());
    }
}
