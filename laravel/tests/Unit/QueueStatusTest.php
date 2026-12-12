<?php

namespace Tests\Unit;

use App\Enums\QueueStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QueueStatusTest extends TestCase
{
    public static function transitions(): array
    {
        return [
            'waiting to called' => [QueueStatus::WAITING, QueueStatus::CALLED, true],
            'waiting to skipped' => [QueueStatus::WAITING, QueueStatus::SKIPPED, true],
            'waiting to cancelled' => [QueueStatus::WAITING, QueueStatus::CANCELLED, true],
            'waiting to in progress' => [QueueStatus::WAITING, QueueStatus::IN_PROGRESS, false],
            'called to in progress' => [QueueStatus::CALLED, QueueStatus::IN_PROGRESS, true],
            'called to skipped' => [QueueStatus::CALLED, QueueStatus::SKIPPED, true],
            'called to completed' => [QueueStatus::CALLED, QueueStatus::COMPLETED, false],
            'in progress to completed' => [QueueStatus::IN_PROGRESS, QueueStatus::COMPLETED, true],
            'in progress to cancelled' => [QueueStatus::IN_PROGRESS, QueueStatus::CANCELLED, true],
            'in progress to skipped' => [QueueStatus::IN_PROGRESS, QueueStatus::SKIPPED, false],
            'skipped to waiting' => [QueueStatus::SKIPPED, QueueStatus::WAITING, true],
            'skipped to called' => [QueueStatus::SKIPPED, QueueStatus::CALLED, false],
            'completed is final' => [QueueStatus::COMPLETED, QueueStatus::WAITING, false],
            'cancelled is final' => [QueueStatus::CANCELLED, QueueStatus::WAITING, false],
        ];
    }

    #[DataProvider('transitions')]
    public function test_transition_rules(QueueStatus $from, QueueStatus $to, bool $allowed): void
    {
        $this->assertSame($allowed, $from->canTransitionTo($to));
    }

    public function test_queued_and_active_groups(): void
    {
        $this->assertTrue(QueueStatus::CALLED->isQueued());
        $this->assertFalse(QueueStatus::IN_PROGRESS->isQueued());
        $this->assertTrue(QueueStatus::IN_PROGRESS->isActive());
        $this->assertFalse(QueueStatus::SKIPPED->isActive());
    }
}
