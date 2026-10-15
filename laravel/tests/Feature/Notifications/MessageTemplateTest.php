<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use App\Models\Clinic;
use App\Models\MessageTemplate;
use Database\Seeders\MessageTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_clinic_gets_every_default_template(): void
    {
        $clinic = Clinic::factory()->create();

        $templates = $clinic->messageTemplates;
        $this->assertCount(12, $templates);

        $called = $templates->where('type', NotificationType::CALLED)->where('channel', NotificationChannel::WHATSAPP)->first();
        $this->assertSame("{clinic}: Token {token}, please proceed to {doctor}'s room now.", $called->body);
        $this->assertTrue($called->is_active);
    }

    public function test_creating_defaults_twice_does_not_duplicate_or_overwrite(): void
    {
        $clinic = Clinic::factory()->create();
        $clinic->messageTemplates()->where('type', NotificationType::JOINED)->update(['body' => 'Custom']);

        MessageTemplate::createDefaultsFor($clinic);

        $this->assertSame(12, $clinic->messageTemplates()->count());
        $this->assertSame(2, $clinic->messageTemplates()->where('body', 'Custom')->count());
    }

    public function test_seeder_fills_clinics_that_have_no_templates(): void
    {
        $clinic = Clinic::factory()->create();
        $clinic->messageTemplates()->delete();

        $this->seed(MessageTemplateSeeder::class);

        $this->assertSame(12, $clinic->messageTemplates()->count());
    }

    public function test_whatsapp_joined_message_points_to_the_qr_code(): void
    {
        $whatsApp = MessageTemplate::defaultBody(NotificationType::JOINED, NotificationChannel::WHATSAPP);

        $this->assertStringContainsString('*{token}*', $whatsApp);
        $this->assertStringContainsString('QR code', $whatsApp);
        $this->assertStringContainsString('{link}', $whatsApp);
        $this->assertSame(MessageTemplate::DEFAULTS['JOINED'], MessageTemplate::defaultBody(NotificationType::JOINED, NotificationChannel::SMS));

        $clinic = Clinic::factory()->create();
        $this->assertSame($whatsApp, $clinic->messageTemplates()->where('type', NotificationType::JOINED)->where('channel', NotificationChannel::WHATSAPP)->value('body'));
    }

    public function test_default_body_covers_every_automatic_type(): void
    {
        foreach ([NotificationType::JOINED, NotificationType::APPROACHING, NotificationType::CALLED, NotificationType::SKIPPED, NotificationType::RECALLED, NotificationType::CANCELLED] as $type) {
            $this->assertStringContainsString('{token}', MessageTemplate::defaultBody($type));
        }
    }
}
