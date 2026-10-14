<?php

namespace Tests\Feature;

use App\Enums\QueueStatus;
use App\Models\Doctor;
use App\Models\QueueEntry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CloseDayTest extends TestCase
{
    use RefreshDatabase;

    public function test_close_day_cancels_the_leftover_line_for_a_date(): void
    {
        $doctor = Doctor::factory()->create();
        $yesterday = today()->subDay();
        $waiting = QueueEntry::factory()->for($doctor)->create(['queue_date' => $yesterday, 'status' => QueueStatus::WAITING]);
        $done = QueueEntry::factory()->for($doctor)->create(['queue_date' => $yesterday, 'status' => QueueStatus::COMPLETED]);
        $today = QueueEntry::factory()->for($doctor)->create(['status' => QueueStatus::WAITING]);

        $this->artisan('clinic:close-day', ['--date' => $yesterday->toDateString()])
            ->expectsOutput('Closed 1 leftover token(s) for '.$yesterday->toDateString().'.')
            ->assertSuccessful();

        $this->assertSame(QueueStatus::CANCELLED, $waiting->fresh()->status);
        $this->assertSame(QueueStatus::COMPLETED, $done->fresh()->status);
        $this->assertSame(QueueStatus::WAITING, $today->fresh()->status);
    }

    public function test_invalid_date_fails(): void
    {
        $this->artisan('clinic:close-day', ['--date' => 'yesterday-ish'])->assertFailed();
    }

    public function test_close_day_is_scheduled_nightly(): void
    {
        $events = collect(app(Schedule::class)->events())->filter(fn ($event) => str_contains($event->command ?? '', 'clinic:close-day'));

        $this->assertCount(1, $events);
        $this->assertSame('59 23 * * *', $events->first()->expression);
    }
}
