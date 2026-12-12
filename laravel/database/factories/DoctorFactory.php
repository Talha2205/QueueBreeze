<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\Doctor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Doctor>
 */
class DoctorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'name' => 'Dr. '.fake()->name(),
            'specialty' => 'General Physician',
            'token_prefix' => strtoupper(fake()->unique()->lexify('???')),
            'avg_consultation_minutes' => 10,
        ];
    }

    public function unavailable(): static
    {
        return $this->state(fn (array $attributes) => ['is_available_today' => false]);
    }
}
