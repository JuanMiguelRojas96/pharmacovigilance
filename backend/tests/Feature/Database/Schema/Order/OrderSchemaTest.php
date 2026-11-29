<?php

namespace Tests\Feature\Database\Schema\Order;

use App\Models\Order\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class OrderSchemaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestDox('Deletes its items when the order is deleted (cascade)')]
    public function shouldDeleteItsItemsWhenDeleted(): void
    {
        $item = OrderItem::factory()->create();

        $item->order->delete();

        $this->assertModelMissing($item);
    }
}
