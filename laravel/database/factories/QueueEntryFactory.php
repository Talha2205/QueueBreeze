<?php

namespace Database\Factories;

use App\Enums\NotificationChannel;
use App\Enums\QueueSource;
use App\Enums\QueueStatus;
use App\Models\Doctor;
use App\Models\QueueEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QueueEntry>
 */
class QueueEntryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'doctor_id' => Doctor::factory(),
            'clinic_id' => fn (array $attributes) => Doctor::find($attributes['doctor_id'])->clinic_id,
            'sequence' => fn (array $attributes) => (int) QueueEntry::where('doctor_id', $attributes['doctor_id'])->max('sequence') + 1,
            'token_number' => fn (array $attributes) => Doctor::find($attributes['doctor_id'])->token_prefix.sprintf('%03d', $attributes['sequence']),
            'sort_order' => fn (array $attributes) => $attributes['sequence'],
            'queue_date' => today(),
            'patient_name' => fake()->name(),
            'patient_phone' => '+92300'.fake()->unique()->numerify('#######'),
            'notification_channel' => NotificationChannel::SMS,
            'source' => QueueSource::ONLINE,
            'status' => QueueStatus::WAITING,
            'joined_at' => now(),
        ];
    }

    public function walkIn(): static
    {
        return $this->state(fn (array $attributes) => [
            'source' => QueueSource::WALK_IN,
            'patient_phone' => null,
            'notification_channel' => null,
        ]);
    }

    public function status(QueueStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }
}
