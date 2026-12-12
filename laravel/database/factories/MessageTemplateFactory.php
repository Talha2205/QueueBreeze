<?php

namespace Database\Factories;

use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use App\Models\Clinic;
use App\Models\MessageTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageTemplate>
 */
class MessageTemplateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'type' => NotificationType::JOINED,
            'channel' => NotificationChannel::SMS,
            'body' => MessageTemplate::defaultBody(NotificationType::JOINED),
            'is_active' => true,
        ];
    }
}
