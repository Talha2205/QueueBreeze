<?php

namespace Tests\Feature\Queue;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\PriorityRule;
use App\Enums\QueueAction;
use App\Enums\QueueStatus;
use App\Enums\RecallPlacement;
use App\Exceptions\Queue\ConsultationInProgress;
use App\Exceptions\Queue\DoctorUnavailable;
use App\Exceptions\Queue\DuplicateToken;
use App\Exceptions\Queue\InvalidQueueTransition;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Models\User;
use App\Services\Queue\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class QueueServiceTest extends TestCase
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

        $this->clinic = Clinic::factory()->create(['notify_threshold' => 1]);
        $this->doctor = Doctor::factory()->for($this->clinic)->create(['name' => 'Dr. Ayesha Khan', 'token_prefix' => 'A']);
        $this->staff = User::factory()->for($this->clinic)->create();
        $this->queue = app(QueueService::class);
    }

    private function join(string $name = 'Patient', NotificationChannel $channel = NotificationChannel::SMS): QueueEntry
    {
        return $this->queue->joinOnline($this->doctor, $name, sprintf('+92300%07d', ++$this->phone), $channel);
    }

    /** @return list<string> token numbers of the WAITING/CALLED line in order */
    private function line(): array
    {
        return QueueEntry::queuedFor($this->doctor, today())->pluck('token_number')->all();
    }

    public function test_online_joins_get_sequential_tokens_in_order(): void
    {
        $first = $this->join('Usman');
        $second = $this->join('Hina');

        $this->assertSame('A001', $first->token_number);
        $this->assertSame('A002', $second->token_number);
        $this->assertSame(['A001', 'A002'], $this->line());
        $this->assertSame(QueueAction::JOINED, $first->events()->sole()->action);
    }

    public function test_joining_close_to_the_front_sends_only_the_approaching_message(): void
    {
        $this->clinic->update(['notify_threshold' => 2]);
        $this->join('Usman');
        $entry = $this->join('Hina');

        $log = NotificationLog::where('queue_entry_id', $entry->id)->sole();
        $this->assertSame(NotificationType::APPROACHING, $log->type);
        $this->assertStringStartsWith($this->clinic->name.': Your turn is approaching. Token A002 is now 2nd in line.', $log->body);
    }

    public function test_join_is_rejected_when_doctor_is_not_taking_tokens(): void
    {
        $this->doctor->update(['is_available_today' => false]);

        $this->expectException(DoctorUnavailable::class);

        $this->join();
    }

    public function test_same_phone_cannot_join_the_same_doctor_twice(): void
    {
        $existing = $this->queue->joinOnline($this->doctor, 'Usman', '+923001234567', NotificationChannel::SMS);

        try {
            $this->queue->joinOnline($this->doctor, 'Usman again', '+923001234567', NotificationChannel::SMS);
            $this->fail('Expected DuplicateToken.');
        } catch (DuplicateToken $exception) {
            $this->assertTrue($existing->is($exception->entry));
        }
    }

    public function test_walk_in_is_checked_in_and_appended(): void
    {
        $this->join();
        $walkIn = $this->queue->addStaffEntry($this->doctor, $this->staff, 'Rashid', null, null, null);

        $this->assertTrue($walkIn->checked_in);
        $this->assertSame(['A001', 'A002'], $this->line());
        $this->assertSame(0, NotificationLog::where('queue_entry_id', $walkIn->id)->count());
    }

    public function test_priority_walk_in_next_in_line_goes_after_current_and_earlier_priority(): void
    {
        $this->join();
        $this->join();
        $this->queue->callNext($this->doctor, $this->staff);
        $this->queue->addStaffEntry($this->doctor, $this->staff, 'Elderly', null, null, 'Elderly patient');
        $this->queue->addStaffEntry($this->doctor, $this->staff, 'Pregnant', null, null, 'Pregnancy');

        $this->assertSame(['A001', 'A003', 'A004', 'A002'], $this->line());
    }

    public function test_priority_after_n(): void
    {
        $this->clinic->update(['priority_rule' => PriorityRule::AFTER_N, 'priority_after_n' => 1]);
        $this->join();
        $this->join();

        $this->queue->addStaffEntry($this->doctor, $this->staff, 'Priority', null, null, 'Disabled');

        $this->assertSame(['A001', 'A003', 'A002'], $this->line());
    }

    public function test_mark_priority_moves_a_waiting_patient(): void
    {
        $this->join();
        $this->join();
        $third = $this->join();

        $this->queue->markPriority($third, 'Child with fever', $this->staff);

        $this->assertSame(['A003', 'A001', 'A002'], $this->line());
        $this->assertSame($this->staff->id, $third->fresh()->priority_marked_by);
    }

    public function test_mark_priority_requires_waiting(): void
    {
        $entry = $this->join();
        $this->queue->callNext($this->doctor, $this->staff);

        $this->expectException(InvalidQueueTransition::class);

        $this->queue->markPriority($entry->fresh(), 'Late', $this->staff);
    }

    public function test_call_next_takes_first_waiting_and_notifies(): void
    {
        $first = $this->join();
        $first->update(['fcm_token' => 'device-token']);
        $this->join();

        $called = $this->queue->callNext($this->doctor, $this->staff);

        $this->assertTrue($first->is($called));
        $this->assertSame(QueueStatus::CALLED, $called->status);
        $this->assertNotNull($called->called_at);
        $this->assertSame($this->clinic->name.": Token A001, please proceed to Dr. Ayesha Khan's room now.", NotificationLog::where('type', NotificationType::CALLED)->sole()->body);
    }

    public function test_call_next_prefers_checked_in_patients(): void
    {
        $this->join();
        $second = $this->join();
        $this->queue->checkIn($second, $this->staff);

        $this->assertTrue($second->is($this->queue->callNext($this->doctor, $this->staff)));
    }

    public function test_call_next_without_preference_ignores_check_in(): void
    {
        $this->clinic->update(['prefer_checked_in' => false]);
        $first = $this->join();
        $second = $this->join();
        $this->queue->checkIn($second, $this->staff);

        $this->assertTrue($first->is($this->queue->callNext($this->doctor, $this->staff)));
    }

    public function test_call_next_on_empty_queue_returns_null(): void
    {
        $this->assertNull($this->queue->callNext($this->doctor, $this->staff));
    }

    public function test_only_one_consultation_at_a_time(): void
    {
        $first = $this->join();
        $second = $this->join();
        $this->queue->call($first, $this->staff);
        $this->queue->call($second, $this->staff);
        $this->queue->start($first->fresh(), $this->staff);

        $this->expectException(ConsultationInProgress::class);

        $this->queue->start($second->fresh(), $this->staff);
    }

    public function test_full_consultation_lifecycle(): void
    {
        $entry = $this->join();
        $this->queue->callNext($this->doctor, $this->staff);
        $this->queue->start($entry->fresh(), $this->staff);
        $this->queue->complete($entry->fresh(), $this->staff);

        $entry->refresh();
        $this->assertSame(QueueStatus::COMPLETED, $entry->status);
        $this->assertNotNull($entry->started_at);
        $this->assertNotNull($entry->completed_at);
        $this->assertSame([QueueAction::JOINED, QueueAction::CALLED, QueueAction::STARTED, QueueAction::COMPLETED], $entry->events()->orderBy('id')->pluck('action')->all());
    }

    public function test_invalid_transition_is_rejected(): void
    {
        $entry = $this->join();

        $this->expectException(InvalidQueueTransition::class);
        $this->expectExceptionMessage('Token A001 cannot move from Waiting to Completed.');

        $this->queue->complete($entry, $this->staff);
    }

    public function test_recall_to_front(): void
    {
        $first = $this->join();
        $this->join();
        $this->join();
        $this->queue->skip($first, $this->staff);
        $this->queue->callNext($this->doctor, $this->staff);

        $this->queue->recall($first->fresh(), $this->staff);

        $this->assertSame(['A001', 'A002', 'A003'], $this->line());
    }

    public function test_recall_after_current(): void
    {
        $this->clinic->update(['recall_placement' => RecallPlacement::AFTER_CURRENT]);
        $first = $this->join();
        $this->join();
        $this->join();
        $this->queue->skip($first, $this->staff);
        $this->queue->callNext($this->doctor, $this->staff);

        $this->queue->recall($first->fresh(), $this->staff);

        $this->assertSame(['A002', 'A001', 'A003'], $this->line());
    }

    public function test_approaching_is_sent_once_as_patients_move_up(): void
    {
        $this->clinic->update(['notify_threshold' => 2]);
        $first = $this->join();
        $second = $this->join();
        $third = $this->join();

        $approaching = fn () => NotificationLog::where('type', NotificationType::APPROACHING)->pluck('queue_entry_id')->sort()->values()->all();
        $this->assertSame([$first->id, $second->id], $approaching());

        $this->queue->callNext($this->doctor, $this->staff);
        $this->assertSame([$first->id, $second->id], $approaching());

        $this->queue->start($first->fresh(), $this->staff);
        $this->queue->complete($first->fresh(), $this->staff);
        $this->assertSame([$first->id, $second->id, $third->id], $approaching());
    }

    public function test_failed_send_is_logged_and_queue_action_succeeds(): void
    {
        config(['services.android_sms.driver' => 'android', 'services.android_sms.url' => 'http://10.0.0.5:8080']);
        Http::fake(['*' => Http::response('down', 500)]);

        $entry = $this->join();

        $this->assertSame(QueueStatus::WAITING, $entry->fresh()->status);
        $this->assertTrue(NotificationLog::where('queue_entry_id', $entry->id)->get()->every(fn ($log) => $log->status === NotificationStatus::FAILED));
    }

    public function test_walk_in_who_enabled_push_is_notified_when_called(): void
    {
        $walkIn = $this->queue->addStaffEntry($this->doctor, $this->staff, 'Rashid', null, null, null);
        $walkIn->update(['fcm_token' => 'device-token']);

        $this->queue->callNext($this->doctor, $this->staff);

        $log = NotificationLog::where('queue_entry_id', $walkIn->id)->where('type', NotificationType::CALLED)->sole();
        $this->assertSame(NotificationChannel::PUSH, $log->channel);
    }

    public function test_actions_use_the_status_current_under_the_lock(): void
    {
        $entry = $this->join();
        $staleCopy = QueueEntry::find($entry->id);
        $this->queue->cancel($entry, null);

        try {
            $this->queue->call($staleCopy, $this->staff);
            $this->fail('A cancelled token must not be called.');
        } catch (InvalidQueueTransition) {
        }

        $this->assertSame(QueueStatus::CANCELLED, $entry->fresh()->status);
        $this->assertSame(0, NotificationLog::where('type', NotificationType::CALLED)->count());
    }

    public function test_check_in_is_idempotent(): void
    {
        $entry = $this->join();

        $this->queue->checkIn($entry, $this->staff);
        $this->queue->checkIn($entry->fresh(), $this->staff);

        $this->assertTrue($entry->fresh()->checked_in);
        $this->assertSame(1, $entry->events()->where('action', QueueAction::CHECKED_IN)->count());
    }

    public function test_patient_can_cancel_their_own_token(): void
    {
        $entry = $this->join();

        $this->queue->cancel($entry, null);

        $this->assertSame(QueueStatus::CANCELLED, $entry->fresh()->status);
        $this->assertSame([], $this->line());
    }

    public function test_close_day_cancels_leftover_queue_only(): void
    {
        $waiting = $this->join();
        $done = $this->join();
        $this->queue->call($done, $this->staff);
        $this->queue->start($done->fresh(), $this->staff);
        $this->queue->complete($done->fresh(), $this->staff);

        $closed = $this->queue->closeDay(today()->toImmutable());

        $this->assertSame(1, $closed);
        $this->assertSame(QueueStatus::CANCELLED, $waiting->fresh()->status);
        $this->assertSame(QueueStatus::COMPLETED, $done->fresh()->status);
    }
}
