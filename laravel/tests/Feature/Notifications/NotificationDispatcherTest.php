<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationMode;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Models\User;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Kreait\Firebase\Contract\Messaging;
use Tests\TestCase;

class NotificationDispatcherTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        config(['firebase.projects.app.credentials' => null]);
        $this->clinic = Clinic::factory()->create();
    }

    private function entry(array $attributes = []): QueueEntry
    {
        return QueueEntry::factory()
            ->for(Doctor::factory()->for($this->clinic))
            ->create($attributes + ['patient_phone' => '+923001234567', 'notification_channel' => NotificationChannel::SMS]);
    }

    private function dispatcher(): NotificationDispatcher
    {
        return app(NotificationDispatcher::class);
    }

    private function failedLog(NotificationChannel $channel, array $attributes = []): NotificationLog
    {
        return NotificationLog::create($attributes + [
            'clinic_id' => $this->clinic->id,
            'channel' => $channel,
            'type' => NotificationType::MANUAL,
            'recipient' => '+923001112233',
            'body' => 'Reminder',
            'status' => NotificationStatus::FAILED,
            'attempts' => 3,
            'provider_response' => 'timeout',
        ]);
    }

    public function test_log_mode_push_is_logged_as_sent(): void
    {
        $entry = $this->entry(['fcm_token' => 'abcdefghijklmnop']);

        $this->dispatcher()->push($entry, NotificationType::CALLED, 'Please come in.');

        $log = NotificationLog::sole();
        $this->assertSame(NotificationChannel::PUSH, $log->channel);
        $this->assertSame(NotificationStatus::SENT, $log->status);
        $this->assertSame('abcdefgh…', $log->recipient);
        $this->assertStringStartsWith('log-', $log->provider_response);
    }

    public function test_live_push_without_firebase_is_failed_not_thrown(): void
    {
        $this->clinic->update(['notification_mode' => NotificationMode::LIVE]);
        $entry = $this->entry(['fcm_token' => 'token-123456789']);

        $this->dispatcher()->push($entry, NotificationType::CALLED, 'Please come in.');

        $push = NotificationLog::sole();
        $this->assertSame(NotificationStatus::FAILED, $push->status);
        $this->assertSame('Firebase not configured', $push->provider_response);
    }

    public function test_live_push_is_delivered_through_firebase(): void
    {
        $this->clinic->update(['notification_mode' => NotificationMode::LIVE]);
        $credentials = tempnam(sys_get_temp_dir(), 'fb');
        config(['firebase.projects.app.credentials' => $credentials]);
        $messaging = \Mockery::mock(Messaging::class);
        $messaging->shouldReceive('send')->once()->andReturn(['name' => 'projects/demo/messages/9']);
        $this->app->instance(Messaging::class, $messaging);

        try {
            $this->dispatcher()->push($this->entry(['fcm_token' => 'device-token']), NotificationType::CALLED, 'Please come in.');
        } finally {
            unlink($credentials);
        }

        $this->assertSame('projects/demo/messages/9', NotificationLog::sole()->provider_response);
    }

    public function test_manual_sms_goes_through_the_gateway(): void
    {
        $sender = User::factory()->for($this->clinic)->create();

        $log = $this->dispatcher()->manual($this->clinic, $sender, NotificationChannel::SMS, 'Clinic closes at 5 today.', null, '+923009998877');

        $log->refresh();
        $this->assertNull($log->queue_entry_id);
        $this->assertSame($sender->id, $log->user_id);
        $this->assertSame(NotificationType::MANUAL, $log->type);
        $this->assertSame('+923009998877', $log->recipient);
        $this->assertSame(NotificationStatus::SENT, $log->status);
        $this->assertSame(1, $log->attempts);
    }

    public function test_manual_whatsapp_is_logged_as_sent_by_staff(): void
    {
        $sender = User::factory()->for($this->clinic)->create();
        Http::fake();

        $log = $this->dispatcher()->manual($this->clinic, $sender, NotificationChannel::WHATSAPP, 'Doctor is running late.', $this->entry(), null);

        $this->assertSame(NotificationStatus::SENT_MANUAL, $log->status);
        $this->assertSame('+923001234567', $log->recipient);
        $this->assertNotNull($log->sent_at);
        Http::assertNothingSent();
    }

    public function test_manual_push_to_patient(): void
    {
        $sender = User::factory()->for($this->clinic)->create();
        $entry = $this->entry(['fcm_token' => 'push-token-xyz']);

        $this->dispatcher()->manual($this->clinic, $sender, NotificationChannel::PUSH, 'Doctor is running late.', $entry, null);

        $log = NotificationLog::sole();
        $this->assertSame(NotificationChannel::PUSH, $log->channel);
        $this->assertSame($entry->id, $log->queue_entry_id);
        $this->assertSame(NotificationStatus::SENT, $log->status);
    }

    public function test_retry_sends_a_failed_sms_again_on_the_same_row(): void
    {
        $failed = $this->failedLog(NotificationChannel::SMS);

        $this->dispatcher()->retry($failed);

        $log = NotificationLog::sole();
        $this->assertSame(NotificationStatus::SENT, $log->status);
        $this->assertSame(4, $log->attempts);
    }

    public function test_retry_refuses_whatsapp_and_unfailed_logs(): void
    {
        foreach ([$this->failedLog(NotificationChannel::WHATSAPP), $this->failedLog(NotificationChannel::SMS, ['status' => NotificationStatus::SENT])] as $log) {
            try {
                $this->dispatcher()->retry($log);
                $this->fail('Expected retry to be refused.');
            } catch (\LogicException) {
            }
        }

        $this->assertSame(2, NotificationLog::count());
    }
}
