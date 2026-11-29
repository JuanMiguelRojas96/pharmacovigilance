<?php

namespace Database\Seeders\Medication;

use App\Models\Medication\Medication;
use Illuminate\Database\Seeder;

/**
 * Compounded medications catalog, including the recalled one.
 */
class MedicationSeeder extends Seeder
{
    public const RECALLED_LOT = '951357';

    /** @var list<array{string, string, string, string}> name, lot, strength, dosage form */
    private const MEDICATIONS = [
        ['Semaglutide', self::RECALLED_LOT, '2.5 mg/mL', 'Injectable solution'],
        ['Tirzepatide', '482910', '5 mg/mL', 'Injectable solution'],
        ['Testosterone Cypionate', '731864', '200 mg/mL', 'Injectable solution'],
        ['Cyanocobalamin (Vitamin B12)', '264519', '1000 mcg/mL', 'Injectable solution'],
        ['NAD+', '583027', '100 mg/mL', 'Injectable solution'],
        ['Progesterone', '619473', '100 mg', 'Capsule'],
        ['Finasteride', '347281', '0.25%', 'Topical solution'],
        ['Tretinoin', '852406', '0.05%', 'Topical cream'],
    ];

    public function run(): void
    {
        foreach (self::MEDICATIONS as [$name, $lot, $strength, $dosageForm]) {
            Medication::query()->create([
                'name' => $name,
                'lot_number' => $lot,
                'strength' => $strength,
                'dosage_form' => $dosageForm,
                'expiration_date' => now()->addMonths(fake()->numberBetween(6, 24))->toDateString(),
            ]);
        }
    }
}
