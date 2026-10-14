<?php

namespace Tests\Feature\Staff;

use App\Enums\NotificationChannel;
use App\Enums\QueueSource;
use App\Enums\QueueStatus;
use App\Models\Doctor;
use App\Models\QueueEntry;
use App\Models\User;
use App\Services\Queue\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class QueueActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->doctor = Doctor::factory()->for($this->user->clinic)->create(['name' => 'Dr. Ayesha Khan', 'token_prefix' => 'A']);
    }

    private function join(string $phone = '+923000000001'): QueueEntry
    {
        return app(QueueService::class)->joinOnline($this->doctor, 'Usman Tariq', $phone, NotificationChannel::SMS);
    }

    public function test_queue_page_shows_summary_and_rows(): void
    {
        $this->join();

        $this->actingAs($this->user)->get("/doctors/{$this->doctor->id}/queue")->assertInertia(fn (Assert $page) => $page
            ->component('staff/doctor-queue')
            ->where('doctor.name', 'Dr. Ayesha Khan')
            ->where('summary.waitingCount', 1)
            ->has('rows', 1)
            ->where('rows.0.token_number', 'A001')
            ->where('rows.0.position', 1)
            ->where('rows.0.phone', '+92 300 000 0001'));
    }

    public function test_call_next(): void
    {
        $entry = $this->join();

        $this->actingAs($this->user)->post("/doctors/{$this->doctor->id}/call-next")
            ->assertRedirect("/doctors/{$this->doctor->id}/queue")
            ->assertSessionHas('success', 'Called token A001 (Usman Tariq).');

        $this->assertSame(QueueStatus::CALLED, $entry->fresh()->status);
    }

    public function test_call_next_with_nobody_waiting(): void
    {
        $this->actingAs($this->user)->post("/doctors/{$this->doctor->id}/call-next")->assertSessionHas('success', 'Nobody is waiting for this doctor.');
    }

    public function test_entry_actions_move_through_the_visit(): void
    {
        $entry = $this->join();

        foreach (['call' => QueueStatus::CALLED, 'start' => QueueStatus::IN_PROGRESS, 'complete' => QueueStatus::COMPLETED] as $action => $expected) {
            $this->actingAs($this->user)->post("/entries/{$entry->id}/{$action}")->assertRedirect("/doctors/{$this->doctor->id}/queue");
            $this->assertSame($expected, $entry->fresh()->status);
        }
    }

    public function test_skip_recall_cancel_and_check_in(): void
    {
        $entry = $this->join();

        $this->actingAs($this->user)->post("/entries/{$entry->id}/check-in");
        $this->assertTrue($entry->fresh()->checked_in);

        $this->actingAs($this->user)->post("/entries/{$entry->id}/skip");
        $this->assertSame(QueueStatus::SKIPPED, $entry->fresh()->status);

        $this->actingAs($this->user)->post("/entries/{$entry->id}/recall");
        $this->assertSame(QueueStatus::WAITING, $entry->fresh()->status);

        $this->actingAs($this->user)->post("/entries/{$entry->id}/cancel");
        $this->assertSame(QueueStatus::CANCELLED, $entry->fresh()->status);
    }

    public function test_invalid_action_shows_an_error_instead_of_crashing(): void
    {
        $entry = $this->join();

        $this->actingAs($this->user)->from("/doctors/{$this->doctor->id}/queue")->post("/entries/{$entry->id}/complete")
            ->assertRedirect("/doctors/{$this->doctor->id}/queue")
            ->assertSessionHas('error', 'Token A001 cannot move from Waiting to Completed.');
    }

    public function test_unknown_action_is_not_found(): void
    {
        $entry = $this->join();

        $this->actingAs($this->user)->post("/entries/{$entry->id}/teleport")->assertNotFound();
    }

    public function test_walk_in_form_and_issue(): void
    {
        $this->actingAs($this->user)->get("/doctors/{$this->doctor->id}/walk-in?priority=1")->assertInertia(fn (Assert $page) => $page
            ->component('staff/walk-in')
            ->where('priority', true));

        $response = $this->actingAs($this->user)->post("/doctors/{$this->doctor->id}/walk-in", [
            'name' => 'Rashid Ali',
            'phone' => '',
            'channel' => null,
            'priority' => false,
        ]);

        $entry = QueueEntry::sole();
        $response->assertRedirect("/entries/{$entry->id}/slip")->assertSessionHas('success', 'Token A001 issued to Rashid Ali.');
        $this->assertSame(QueueSource::WALK_IN, $entry->source);
        $this->assertTrue($entry->checked_in);
    }

    public function test_priority_walk_in_needs_a_reason_and_jumps_the_line(): void
    {
        $this->join();
        $this->join('+923000000002');

        $this->actingAs($this->user)->post("/doctors/{$this->doctor->id}/walk-in", ['name' => 'Elderly', 'priority' => true, 'priority_reason' => ''])
            ->assertSessionHasErrors('priority_reason');

        $this->actingAs($this->user)->post("/doctors/{$this->doctor->id}/walk-in", ['name' => 'Elderly', 'priority' => true, 'priority_reason' => 'Elderly patient']);

        $this->assertSame(['A003', 'A001', 'A002'], QueueEntry::queuedFor($this->doctor, today())->pluck('token_number')->all());
    }

    public function test_walk_in_phone_needs_a_channel(): void
    {
        $this->actingAs($this->user)->post("/doctors/{$this->doctor->id}/walk-in", ['name' => 'Hina', 'phone' => '03001234567'])
            ->assertSessionHasErrors('channel');
    }

    public function test_mark_priority(): void
    {
        $this->join();
        $second = $this->join('+923000000002');

        $this->actingAs($this->user)->get("/entries/{$second->id}/priority")->assertInertia(fn (Assert $page) => $page->component('staff/mark-priority'));
        $this->actingAs($this->user)->post("/entries/{$second->id}/priority", ['priority_reason' => 'Pregnancy'])
            ->assertRedirect("/doctors/{$this->doctor->id}/queue");

        $this->assertTrue($second->fresh()->is_priority);
        $this->assertSame('A002', QueueEntry::queuedFor($this->doctor, today())->first()->token_number);
    }

    public function test_token_slip(): void
    {
        $entry = $this->join();

        $this->actingAs($this->user)->get("/entries/{$entry->id}/slip")->assertInertia(fn (Assert $page) => $page
            ->component('staff/token-slip')
            ->where('entry.token_number', 'A001')
            ->where('entry.tracking_url', url("/q/{$entry->public_id}")));
    }
}
