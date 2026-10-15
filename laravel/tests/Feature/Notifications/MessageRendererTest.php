<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use App\Enums\QueueStatus;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\QueueEntry;
use App\Services\Notifications\MessageRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MessageRendererTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::factory()->create(['name' => 'City Care', 'wait_range_buffer_percent' => 25]);
        $this->doctor = Doctor::factory()->for($this->clinic)->create(['name' => 'Dr. Ayesha', 'token_prefix' => 'A', 'avg_consultation_minutes' => 10]);
    }

    private function entry(array $attributes = []): QueueEntry
    {
        return QueueEntry::factory()->for($this->doctor)->create($attributes);
    }

    private function renderer(): MessageRenderer
    {
        return app(MessageRenderer::class);
    }

    public function test_joined_message_fills_every_placeholder(): void
    {
        $this->entry(['status' => QueueStatus::CALLED]);
        $second = $this->entry();

        $message = $this->renderer()->render($second, NotificationType::JOINED, NotificationChannel::SMS);

        $this->assertSame(
            'City Care: Your token is A002 for Dr. Ayesha. You are 2nd in line. Est. wait 10-15 min. Track live: '.route('patient.token', $second->public_id),
            $message,
        );
        $this->assertStringStartsWith('http', route('patient.token', $second->public_id));
    }

    public function test_wait_range_keeps_sms_in_the_plain_gsm_alphabet(): void
    {
        $this->assertSame('20-25 min', $this->renderer()->sampleValues($this->clinic)['{wait}']);
    }

    public function test_now_serving_and_first_in_line(): void
    {
        $this->clinic->messageTemplates()->where('type', NotificationType::APPROACHING)->update(['body' => 'Now {now_serving}; you are {position}, wait {wait}']);
        $first = $this->entry();

        $this->assertSame('Now -; you are 1st, wait a few min', $this->renderer()->render($first, NotificationType::APPROACHING, NotificationChannel::WHATSAPP));

        $first->update(['status' => QueueStatus::IN_PROGRESS]);
        $next = $this->entry();
        $this->assertSame('Now A001; you are 1st, wait a few min', $this->renderer()->render($next, NotificationType::APPROACHING, NotificationChannel::WHATSAPP));
    }

    public function test_uses_the_template_for_the_channel(): void
    {
        $this->clinic->messageTemplates()->where('type', NotificationType::CALLED)->where('channel', NotificationChannel::WHATSAPP)->update(['body' => '*{token}* — come in']);
        $entry = $this->entry();

        $this->assertSame('*A001* — come in', $this->renderer()->render($entry, NotificationType::CALLED, NotificationChannel::WHATSAPP));
        $this->assertSame("City Care: Token A001, please proceed to Dr. Ayesha's room now.", $this->renderer()->render($entry, NotificationType::CALLED, NotificationChannel::SMS));
    }

    public function test_inactive_template_returns_null(): void
    {
        $this->clinic->messageTemplates()->where('type', NotificationType::SKIPPED)->where('channel', NotificationChannel::SMS)->update(['is_active' => false]);

        $this->assertNull($this->renderer()->render($this->entry(), NotificationType::SKIPPED, NotificationChannel::SMS));
    }

    public function test_missing_template_falls_back_to_the_default(): void
    {
        $this->clinic->messageTemplates()->delete();

        $this->assertSame('City Care: Token A001 has been cancelled. Thank you.', $this->renderer()->render($this->entry(), NotificationType::CANCELLED, NotificationChannel::SMS));
    }

    public function test_push_uses_the_sms_wording(): void
    {
        $this->clinic->messageTemplates()->where('type', NotificationType::CALLED)->where('channel', NotificationChannel::SMS)->update(['body' => 'SMS {token}']);

        $this->assertSame('SMS A001', $this->renderer()->render($this->entry(), NotificationType::CALLED, NotificationChannel::PUSH));
    }

    public static function ordinals(): array
    {
        return [[1, '1st'], [2, '2nd'], [3, '3rd'], [4, '4th'], [11, '11th'], [12, '12th'], [13, '13th'], [21, '21st'], [22, '22nd'], [103, '103rd'], [111, '111th']];
    }

    #[DataProvider('ordinals')]
    public function test_ordinal(int $number, string $expected): void
    {
        $this->assertSame($expected, MessageRenderer::ordinal($number));
    }

    public function test_preview_with_sample_values(): void
    {
        $values = $this->renderer()->sampleValues($this->clinic);

        $this->assertSame('City Care: A007 with Dr. Ayesha', $this->renderer()->fill('{clinic}: {token} with {doctor}', $values));
        $this->assertSame(MessageRendererTest::placeholders(), array_keys($values));
    }

    /** @return list<string> */
    private static function placeholders(): array
    {
        return ['{clinic}', '{token}', '{doctor}', '{position}', '{wait}', '{now_serving}', '{link}'];
    }
}
