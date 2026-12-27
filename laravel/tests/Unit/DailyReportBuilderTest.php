<?php

namespace Tests\Unit;

use App\Enums\QueueSource;
use App\Enums\QueueStatus;
use App\Models\QueueEntry;
use App\Services\Queue\DailyReportBuilder;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class DailyReportBuilderTest extends TestCase
{
    private function entry(array $attributes): QueueEntry
    {
        return new QueueEntry($attributes + [
            'source' => QueueSource::ONLINE,
            'status' => QueueStatus::WAITING,
            'is_priority' => false,
            'joined_at' => CarbonImmutable::parse('2026-10-14 09:00'),
        ]);
    }

    public function test_summarize_counts_and_averages(): void
    {
        $entries = [
            $this->entry([
                'status' => QueueStatus::COMPLETED,
                'started_at' => CarbonImmutable::parse('2026-10-14 09:20'),
                'completed_at' => CarbonImmutable::parse('2026-10-14 09:30'),
            ]),
            $this->entry([
                'status' => QueueStatus::COMPLETED,
                'source' => QueueSource::WALK_IN,
                'is_priority' => true,
                'started_at' => CarbonImmutable::parse('2026-10-14 09:10'),
                'completed_at' => CarbonImmutable::parse('2026-10-14 09:30'),
            ]),
            $this->entry(['status' => QueueStatus::CANCELLED, 'skipped_at' => CarbonImmutable::parse('2026-10-14 09:40')]),
        ];

        $summary = (new DailyReportBuilder)->summarize($entries);

        $this->assertSame(3, $summary['total']);
        $this->assertSame(2, $summary['served']);
        $this->assertSame(1, $summary['walkIns']);
        $this->assertSame(2, $summary['online']);
        $this->assertSame(1, $summary['priority']);
        $this->assertSame(1, $summary['skipped']);
        $this->assertSame(1, $summary['cancelled']);
        $this->assertSame(15.0, $summary['avgWaitMinutes']);
        $this->assertSame(15.0, $summary['avgConsultationMinutes']);
    }

    public function test_by_hour_fills_quiet_hours_between_the_first_and_last_patient(): void
    {
        $at = fn (string $time) => $this->entry(['joined_at' => CarbonImmutable::parse('2026-10-14 '.$time)]);

        $this->assertSame([
            ['hour' => 9, 'total' => 2],
            ['hour' => 10, 'total' => 0],
            ['hour' => 11, 'total' => 1],
        ], (new DailyReportBuilder)->byHour([$at('11:05'), $at('09:00'), $at('09:59')]));
        $this->assertSame([], (new DailyReportBuilder)->byHour([]));
    }

    public function test_empty_day_has_no_averages(): void
    {
        $summary = (new DailyReportBuilder)->summarize([]);

        $this->assertSame(0, $summary['total']);
        $this->assertNull($summary['avgWaitMinutes']);
        $this->assertNull($summary['avgConsultationMinutes']);
    }
}
