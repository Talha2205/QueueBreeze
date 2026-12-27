<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\QueueStatus;
use App\Jobs\SendSmsJob;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Models\User;
use App\Services\Notifications\QueueNotifier;
use App\Services\Queue\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class QueueNotifierTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private Doctor $doctor;

    private User $staff;

    private QueueService $queue;

    private int $phone = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clinic = Clinic::factory()->create(['name' => 'City Care', 'notify_threshold' => 2]);
        $this->doctor = Doctor::factory()->for($this->clinic)->create(['name' => 'Dr. Ayesha', 'token_prefix' => 'A']);
        $this->staff = User::factory()->for($this->clinic)->create();
        $this->queue = app(QueueService::class);
    }

    private function join(NotificationChannel $channel = NotificationChannel::SMS): QueueEntry
    {
        return $this->queue->joinOnline($this->doctor, 'Patient', sprintf('+92300%07d', ++$this->phone), $channel);
    }

    /** @return list<int> entry ids that have a log of this type */
    private function notified(NotificationType $type): array
    {
        return NotificationLog::where('type', $type)->orderBy('queue_entry_id')->pluck('queue_entry_id')->all();
    }

    public function test_sms_patient_gets_a_queued_log_and_a_job_on_the_notifications_queue(): void
    {
        Queue::fake();

        $entry = $this->join();

        $log = NotificationLog::sole();
        $this->assertSame(NotificationType::APPROACHING, $log->type);
        $this->assertSame(NotificationChannel::SMS, $log->channel);
        $this->assertSame(NotificationStatus::QUEUED, $log->status);
        $this->assertSame($entry->id, $log->queue_entry_id);
        $this->assertSame('+923000000001', $log->recipient);
        $this->assertStringStartsWith('City Care: Your turn is approaching. Token A001 is now 1st in line.', $log->body);
        Queue::assertPushedOn('notifications', SendSmsJob::class, fn (SendSmsJob $job) => $job->logId === $log->id);
    }

    public function test_whatsapp_patient_gets_a_pending_manual_log_and_no_job(): void
    {
        Queue::fake();

        $this->join(NotificationChannel::WHATSAPP);

        $log = NotificationLog::sole();
        $this->assertSame(NotificationType::APPROACHING, $log->type);
        $this->assertSame(NotificationChannel::WHATSAPP, $log->channel);
        $this->assertSame(NotificationStatus::PENDING_MANUAL, $log->status);
        Queue::assertNotPushed(SendSmsJob::class);
    }

    public function test_the_phone_only_ever_gets_the_approaching_message(): void
    {
        foreach ([NotificationChannel::SMS, NotificationChannel::WHATSAPP] as $channel) {
            $entry = $this->join($channel);
            $this->queue->call($entry, $this->staff);
            $this->queue->start($entry->fresh(), $this->staff);
            $this->queue->complete($entry->fresh(), $this->staff);

            $this->assertEquals([NotificationType::APPROACHING], NotificationLog::where('queue_entry_id', $entry->id)->pluck('type')->all());
        }
    }

    public function test_a_patient_far_back_in_line_gets_no_phone_message_yet(): void
    {
        $this->join();
        $this->join();
        $third = $this->join();

        $this->assertSame(0, NotificationLog::where('queue_entry_id', $third->id)->count());
    }

    public function test_walk_in_without_phone_is_skipped_silently(): void
    {
        $this->queue->addStaffEntry($this->doctor, $this->staff, 'Rashid', null, null, null);
        $this->queue->callNext($this->doctor, $this->staff);

        $this->assertSame(0, NotificationLog::count());
    }

    public function test_approaching_fires_once_when_a_patient_reaches_the_threshold(): void
    {
        $first = $this->join();
        $second = $this->join();
        $third = $this->join();
        $fourth = $this->join();

        $this->assertSame([$first->id, $second->id], $this->notified(NotificationType::APPROACHING));

        $this->queue->callNext($this->doctor, $this->staff);
        $this->assertSame([$first->id, $second->id], $this->notified(NotificationType::APPROACHING), 'A001 is still in line while called.');

        $this->queue->start($first->fresh(), $this->staff);
        $this->assertSame([$first->id, $second->id, $third->id], $this->notified(NotificationType::APPROACHING));

        $this->queue->complete($first->fresh(), $this->staff);
        $this->queue->checkIn($fourth, $this->staff);
        $this->assertSame([$first->id, $second->id, $third->id], $this->notified(NotificationType::APPROACHING));
        $this->assertTrue($third->fresh()->approaching_notified);
        $this->assertFalse($fourth->fresh()->approaching_notified);
    }

    public function test_recall_resets_approaching_so_it_is_sent_again(): void
    {
        $first = $this->join();
        $this->join();
        $this->join();
        $this->queue->callNext($this->doctor, $this->staff);
        $this->queue->skip($first->fresh(), $this->staff);

        $this->queue->recall($first->fresh(), $this->staff);

        $logs = NotificationLog::where('queue_entry_id', $first->id)->orderBy('id')->pluck('type')->all();
        $this->assertEquals([
            NotificationType::APPROACHING,
            NotificationType::APPROACHING,
        ], $logs);
        $this->assertTrue($first->fresh()->approaching_notified);
    }

    public function test_the_same_event_is_not_sent_twice(): void
    {
        $entry = $this->join();
        $entry->update(['fcm_token' => 'device-token']);

        app(QueueNotifier::class)->notify($entry, NotificationType::JOINED);
        app(QueueNotifier::class)->notify($entry, NotificationType::JOINED);

        $this->assertSame(1, NotificationLog::where('type', NotificationType::JOINED)->count());
    }

    public function test_a_recalled_patient_is_told_again_when_called_again(): void
    {
        $first = $this->join();
        $first->update(['fcm_token' => 'device-token']);
        $this->queue->call($first, $this->staff);
        $this->queue->skip($first->fresh(), $this->staff);
        $this->queue->recall($first->fresh(), $this->staff);
        $this->queue->call($first->fresh(), $this->staff);
        $this->queue->skip($first->fresh(), $this->staff);

        $this->assertSame(2, NotificationLog::where('queue_entry_id', $first->id)->where('type', NotificationType::CALLED)->count());
        $this->assertSame(2, NotificationLog::where('queue_entry_id', $first->id)->where('type', NotificationType::SKIPPED)->count());
    }

    /** @return array<string, string> type => status of each WhatsApp log for the entry */
    private function whatsAppStatuses(QueueEntry $entry): array
    {
        return NotificationLog::where('queue_entry_id', $entry->id)->orderBy('id')->get()
            ->mapWithKeys(fn (NotificationLog $log) => [$log->type->value => $log->status->value])->all();
    }

    public function test_pending_whatsapp_messages_are_retired_once_the_patient_moves_on(): void
    {
        $entry = $this->join(NotificationChannel::WHATSAPP);
        $this->assertSame(['APPROACHING' => 'PENDING_MANUAL'], $this->whatsAppStatuses($entry));

        $this->queue->call($entry, $this->staff);
        $this->assertSame(['APPROACHING' => 'DISMISSED'], $this->whatsAppStatuses($entry));
        $this->assertSame('Not needed any more: token is now Called', NotificationLog::sole()->provider_response);
    }

    public function test_cancelling_leaves_no_whatsapp_message_to_send(): void
    {
        $entry = $this->join(NotificationChannel::WHATSAPP);

        $this->queue->cancel($entry, null);

        $this->assertSame(['APPROACHING' => 'DISMISSED'], $this->whatsAppStatuses($entry));
    }

    public function test_closing_the_day_retires_pending_whatsapp_messages(): void
    {
        $entry = $this->join(NotificationChannel::WHATSAPP);

        $this->queue->closeDay(today());

        $this->assertSame(0, NotificationLog::where('queue_entry_id', $entry->id)->where('status', NotificationStatus::PENDING_MANUAL)->count());
    }

    public function test_push_still_goes_out_when_the_sms_fails_inline(): void
    {
        config(['services.android_sms.driver' => 'android', 'services.android_sms.url' => 'http://192.168.1.50:8080']);
        Http::fake(['*' => Http::failedConnection()]);
        $entry = QueueEntry::factory()->for($this->doctor)->create(['fcm_token' => 'device-token']);

        app(QueueNotifier::class)->checkApproaching($this->doctor->id, today());

        $logs = NotificationLog::where('queue_entry_id', $entry->id)->where('type', NotificationType::APPROACHING)->get();
        $this->assertEqualsCanonicalizing([NotificationChannel::SMS, NotificationChannel::PUSH], $logs->pluck('channel')->all());
    }

    public function test_one_failing_sms_does_not_stop_other_approaching_messages(): void
    {
        $first = QueueEntry::factory()->for($this->doctor)->create();
        $second = QueueEntry::factory()->for($this->doctor)->create();
        config(['services.android_sms.driver' => 'android', 'services.android_sms.url' => 'http://192.168.1.50:8080']);
        Http::fake(['*' => Http::failedConnection()]);

        app(QueueNotifier::class)->checkApproaching($this->doctor->id, today());

        $this->assertSame([$first->id, $second->id], $this->notified(NotificationType::APPROACHING));
    }

    public function test_cancel_notifies_the_patient_by_push(): void
    {
        $entry = $this->join(NotificationChannel::WHATSAPP);
        $entry->update(['fcm_token' => 'device-token']);

        $this->queue->cancel($entry, null);

        $this->assertSame('City Care: Token A001 has been cancelled. Thank you.', NotificationLog::where('type', NotificationType::CANCELLED)->sole()->body);
    }

    public function test_closing_the_day_sends_no_cancellations(): void
    {
        $this->join();

        $this->queue->closeDay(today());

        $this->assertSame(0, NotificationLog::where('type', NotificationType::CANCELLED)->count());
    }

    public function test_switched_off_template_is_not_sent_on_that_channel_only(): void
    {
        $this->clinic->messageTemplates()->where('type', NotificationType::APPROACHING)->where('channel', NotificationChannel::WHATSAPP)->update(['is_active' => false]);
        $this->join(NotificationChannel::WHATSAPP);
        $sms = $this->join();

        $this->assertSame([$sms->id], $this->notified(NotificationType::APPROACHING));
    }

    public function test_push_only_walk_in_is_still_notified(): void
    {
        $walkIn = $this->queue->addStaffEntry($this->doctor, $this->staff, 'Rashid', null, null, null);
        $walkIn->update(['fcm_token' => 'device-token']);

        $this->queue->callNext($this->doctor, $this->staff);

        $log = NotificationLog::where('type', NotificationType::CALLED)->sole();
        $this->assertSame(NotificationChannel::PUSH, $log->channel);
        $this->assertSame("City Care: Token A001, please proceed to Dr. Ayesha's room now.", $log->body);
    }

    public function test_queue_actions_succeed_while_the_sms_gateway_is_down(): void
    {
        config(['services.android_sms.driver' => 'android', 'services.android_sms.url' => 'http://192.168.1.50:8080']);
        Http::fake(['*' => Http::failedConnection()]);

        $entry = $this->join();
        $called = $this->queue->callNext($this->doctor, $this->staff);

        $this->assertTrue($entry->is($called));
        $this->assertSame(QueueStatus::CALLED, $entry->fresh()->status);
        $log = NotificationLog::where('type', NotificationType::APPROACHING)->sole();
        $this->assertSame(NotificationStatus::FAILED, $log->status);
        $this->assertSame('Gateway phone unreachable at 192.168.1.50', $log->provider_response);
    }
}
