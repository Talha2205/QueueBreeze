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
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Kreait\Firebase\Contract\Messaging;
use Tests\TestCase;

class ChannelLoggingTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.twilio.sid' => 'ACtest',
            'services.twilio.token' => 'secret',
            'services.twilio.sms_from' => '+15005550006',
            'services.twilio.whatsapp_from' => '+14155238886',
            'firebase.projects.app.credentials' => null,
        ]);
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

    public function test_log_mode_sms_is_logged_as_sent(): void
    {
        $entry = $this->entry();

        $this->dispatcher()->queueUpdate($entry, NotificationType::JOINED, 'Token A001 confirmed.');

        $log = NotificationLog::sole();
        $this->assertSame(NotificationChannel::SMS, $log->channel);
        $this->assertSame(NotificationType::JOINED, $log->type);
        $this->assertSame(NotificationStatus::SENT, $log->status);
        $this->assertSame('+923001234567', $log->recipient);
        $this->assertSame('Token A001 confirmed.', $log->body);
        $this->assertStringStartsWith('log-', $log->provider_response);
        $this->assertNotNull($log->sent_at);
    }

    public function test_whatsapp_entry_with_push_token_gets_both_channels(): void
    {
        $entry = $this->entry(['notification_channel' => NotificationChannel::WHATSAPP, 'fcm_token' => 'abcdefghijklmnop']);

        $this->dispatcher()->queueUpdate($entry, NotificationType::CALLED, 'Please come in.');

        $logs = NotificationLog::orderBy('id')->get();
        $this->assertEquals([NotificationChannel::WHATSAPP, NotificationChannel::PUSH], $logs->pluck('channel')->all());
        $this->assertSame('abcdefgh…', $logs[1]->recipient);
        $this->assertTrue($logs->every(fn ($log) => $log->status === NotificationStatus::SENT));
    }

    public function test_live_twilio_failure_is_logged_and_rethrown(): void
    {
        $this->clinic->update(['notification_mode' => NotificationMode::LIVE]);
        Http::fake(['api.twilio.com/*' => Http::response(['message' => 'Twilio is down'], 500)]);
        $entry = $this->entry();

        try {
            $this->dispatcher()->queueUpdate($entry, NotificationType::JOINED, 'Hello');
            $this->fail('Expected the Twilio failure to propagate so the queue retries.');
        } catch (RequestException) {
        }

        $log = NotificationLog::sole();
        $this->assertSame(NotificationStatus::FAILED, $log->status);
        $this->assertStringContainsString('Twilio is down', $log->provider_response);
    }

    public function test_failing_channel_does_not_strand_the_other_channels(): void
    {
        $this->clinic->update(['notification_mode' => NotificationMode::LIVE]);
        Http::fake(['api.twilio.com/*' => Http::response('down', 500)]);
        $credentials = tempnam(sys_get_temp_dir(), 'fb');
        config(['firebase.projects.app.credentials' => $credentials]);
        $messaging = \Mockery::mock(Messaging::class);
        $messaging->shouldReceive('send')->once()->andReturn(['name' => 'projects/demo/messages/9']);
        $this->app->instance(Messaging::class, $messaging);
        $entry = $this->entry(['notification_channel' => NotificationChannel::WHATSAPP, 'fcm_token' => 'device-token']);

        try {
            $this->dispatcher()->queueUpdate($entry, NotificationType::CALLED, 'Please come in.');
            $this->fail('The WhatsApp failure should still be reported to the caller.');
        } catch (RequestException) {
        } finally {
            unlink($credentials);
        }

        $this->assertSame(NotificationStatus::FAILED, NotificationLog::where('channel', NotificationChannel::WHATSAPP)->sole()->status);
        $this->assertSame(NotificationStatus::SENT, NotificationLog::where('channel', NotificationChannel::PUSH)->sole()->status);
    }

    public function test_push_only_patient_gets_queue_updates(): void
    {
        $entry = $this->entry(['patient_phone' => null, 'notification_channel' => null, 'fcm_token' => 'device-token']);

        $this->dispatcher()->queueUpdate($entry, NotificationType::CALLED, 'Please come in.');

        $log = NotificationLog::sole();
        $this->assertSame(NotificationChannel::PUSH, $log->channel);
        $this->assertSame(NotificationStatus::SENT, $log->status);
    }

    public function test_live_push_without_firebase_is_failed_not_thrown(): void
    {
        $this->clinic->update(['notification_mode' => NotificationMode::LIVE]);
        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM1'], 201)]);
        $entry = $this->entry(['fcm_token' => 'token-123456789']);

        $this->dispatcher()->queueUpdate($entry, NotificationType::CALLED, 'Please come in.');

        $push = NotificationLog::where('channel', NotificationChannel::PUSH)->sole();
        $this->assertSame(NotificationStatus::FAILED, $push->status);
        $this->assertSame('Firebase not configured', $push->provider_response);
        $this->assertSame(NotificationStatus::SENT, NotificationLog::where('channel', NotificationChannel::SMS)->sole()->status);
    }

    public function test_queue_update_is_sent_only_once_per_type(): void
    {
        $entry = $this->entry();

        $this->dispatcher()->queueUpdate($entry, NotificationType::APPROACHING, 'Soon');
        $this->dispatcher()->queueUpdate($entry, NotificationType::APPROACHING, 'Soon');

        $this->assertSame(1, NotificationLog::count());
    }

    public function test_entry_without_phone_is_not_notified(): void
    {
        $entry = $this->entry(['patient_phone' => null, 'notification_channel' => null]);

        $this->dispatcher()->queueUpdate($entry, NotificationType::CALLED, 'Please come in.');

        $this->assertSame(0, NotificationLog::count());
    }

    public function test_manual_message_to_bare_phone(): void
    {
        $sender = User::factory()->for($this->clinic)->create();

        $this->dispatcher()->manual($this->clinic, $sender, NotificationChannel::WHATSAPP, 'Clinic closes at 5 today.', null, '+923009998877');

        $log = NotificationLog::sole();
        $this->assertNull($log->queue_entry_id);
        $this->assertSame($sender->id, $log->user_id);
        $this->assertSame(NotificationType::MANUAL, $log->type);
        $this->assertSame(NotificationChannel::WHATSAPP, $log->channel);
        $this->assertSame('+923009998877', $log->recipient);
        $this->assertSame(NotificationStatus::SENT, $log->status);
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

    public function test_resend_failed_log_sends_a_new_copy(): void
    {
        $sender = User::factory()->for($this->clinic)->create();
        $failed = NotificationLog::create([
            'clinic_id' => $this->clinic->id,
            'channel' => NotificationChannel::SMS,
            'type' => NotificationType::MANUAL,
            'recipient' => '+923001112233',
            'body' => 'Reminder',
            'status' => NotificationStatus::FAILED,
            'provider_response' => 'timeout',
        ]);

        $this->dispatcher()->resend($failed, $sender);

        $copy = NotificationLog::whereKeyNot($failed->id)->sole();
        $this->assertSame('Reminder', $copy->body);
        $this->assertSame('+923001112233', $copy->recipient);
        $this->assertSame(NotificationChannel::SMS, $copy->channel);
        $this->assertSame(NotificationStatus::SENT, $copy->status);
        $this->assertSame($sender->id, $copy->user_id);
    }
}
