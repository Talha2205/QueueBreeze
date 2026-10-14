<?php

namespace Tests\Unit;

use App\Enums\PriorityRule;
use App\Enums\QueueStatus;
use App\Models\QueueEntry;
use App\Services\Queue\PriorityPlacer;
use PHPUnit\Framework\TestCase;

class PriorityPlacerTest extends TestCase
{
    /** @return list<QueueEntry> built from a compact spec like ['C', 'P', 'W'] (called, priority waiting, waiting) */
    private function line(array $spec): array
    {
        return array_map(fn (string $code) => new QueueEntry([
            'status' => 'C' === $code ? QueueStatus::CALLED : QueueStatus::WAITING,
            'is_priority' => 'P' === $code,
        ]), $spec);
    }

    public function test_next_in_line_goes_to_front_of_empty_queue(): void
    {
        $this->assertSame(0, (new PriorityPlacer())->priorityIndex([], PriorityRule::NEXT_IN_LINE, 3));
    }

    public function test_next_in_line_goes_after_called_patients(): void
    {
        $this->assertSame(2, (new PriorityPlacer())->priorityIndex($this->line(['C', 'C', 'W', 'W']), PriorityRule::NEXT_IN_LINE, 3));
    }

    public function test_next_in_line_queues_behind_earlier_priority_patients(): void
    {
        $this->assertSame(3, (new PriorityPlacer())->priorityIndex($this->line(['C', 'P', 'P', 'W']), PriorityRule::NEXT_IN_LINE, 3));
    }

    public function test_after_n_skips_n_waiting_patients(): void
    {
        $this->assertSame(3, (new PriorityPlacer())->priorityIndex($this->line(['C', 'W', 'W', 'W', 'W']), PriorityRule::AFTER_N, 2));
    }

    public function test_after_n_is_capped_at_end_of_line(): void
    {
        $this->assertSame(2, (new PriorityPlacer())->priorityIndex($this->line(['W', 'W']), PriorityRule::AFTER_N, 5));
    }

    public function test_after_zero_means_right_after_called(): void
    {
        $this->assertSame(1, (new PriorityPlacer())->priorityIndex($this->line(['C', 'W']), PriorityRule::AFTER_N, 0));
    }

    public function test_recall_to_front(): void
    {
        $this->assertSame(0, (new PriorityPlacer())->recallIndex($this->line(['C', 'W']), false));
    }

    public function test_recall_after_current(): void
    {
        $this->assertSame(1, (new PriorityPlacer())->recallIndex($this->line(['C', 'W']), true));
    }
}
