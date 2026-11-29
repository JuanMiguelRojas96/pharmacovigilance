<?php

namespace Database\Factories\Medication;

use App\Models\Medication\Medication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Medication>
 */
class MedicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Semaglutide', 'Tirzepatide', 'Testosterone Cypionate', 'Vitamin B12', 'NAD+', 'Sermorelin', 'Progesterone', 'Finasteride']),
            'lot_number' => fake()->unique()->numerify('######'),
            'strength' => fake()->randomElement(['2.5 mg/mL', '5 mg/mL', '200 mg/mL', '1000 mcg/mL', '100 mg']),
            'dosage_form' => fake()->randomElement(['Injectable solution', 'Capsule', 'Topical cream', 'Oral suspension']),
            'expiration_date' => fake()->dateTimeBetween('+3 months', '+2 years')->format('Y-m-d'),
        ];
    }
}
