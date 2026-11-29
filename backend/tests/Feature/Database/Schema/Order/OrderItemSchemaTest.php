<?php

namespace Tests\Feature\Database\Schema\Order;

use App\Models\Order\OrderItem;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class OrderItemSchemaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestDox('Rejects the same medication twice in one order')]
    public function shouldRejectTheSameMedicationTwiceInOneOrder(): void
    {
        $item = OrderItem::factory()->create();

        $this->expectException(QueryException::class);

        OrderItem::factory()->create([
            'order_id' => $item->order_id,
            'medication_id' => $item->medication_id,
        ]);
    }
}
