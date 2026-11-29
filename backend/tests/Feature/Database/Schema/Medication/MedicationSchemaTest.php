<?php

namespace Tests\Feature\Database\Schema\Medication;

use App\Models\Medication\Medication;
use App\Models\Order\OrderItem;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class MedicationSchemaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    #[TestDox('Rejects two medications with the same lot number')]
    public function shouldRejectADuplicatedLotNumber(): void
    {
        Medication::factory()->create(['lot_number' => '951357']);

        $this->expectException(QueryException::class);

        Medication::factory()->create(['lot_number' => '951357']);
    }

    #[Test]
    #[TestDox('Prevents deleting a medication that appears in an order (restrict)')]
    public function shouldPreventDeletingAMedicationThatWasSold(): void
    {
        $item = OrderItem::factory()->create();

        $this->expectException(QueryException::class);

        $item->medication->delete();
    }
}
