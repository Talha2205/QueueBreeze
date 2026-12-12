<?php

namespace App\Services\Queue;

use App\Enums\QueueSource;
use App\Enums\QueueStatus;
use App\Models\QueueEntry;
use Carbon\CarbonInterface;

final class DailyReportBuilder
{
    /**
     * @param  iterable<QueueEntry>  $entries
     * @return array{total: int, served: int, walkIns: int, online: int, priority: int, skipped: int, cancelled: int, avgWaitMinutes: ?float, avgConsultationMinutes: ?float}
     */
    public function summarize(iterable $entries): array
    {
        $summary = ['total' => 0, 'served' => 0, 'walkIns' => 0, 'online' => 0, 'priority' => 0, 'skipped' => 0, 'cancelled' => 0];
        $waits = [];
        $consultations = [];

        foreach ($entries as $entry) {
            $summary['total']++;
            if ($entry->status === QueueStatus::COMPLETED) {
                $summary['served']++;
            }
            if ($entry->status === QueueStatus::CANCELLED) {
                $summary['cancelled']++;
            }
            if ($entry->source === QueueSource::WALK_IN) {
                $summary['walkIns']++;
            } else {
                $summary['online']++;
            }
            if ($entry->is_priority) {
                $summary['priority']++;
            }
            if ($entry->skipped_at !== null) {
                $summary['skipped']++;
            }
            if ($entry->started_at !== null) {
                $waits[] = $this->minutesBetween($entry->joined_at, $entry->started_at);
            }
            if ($entry->started_at !== null && $entry->completed_at !== null) {
                $consultations[] = $this->minutesBetween($entry->started_at, $entry->completed_at);
            }
        }

        return $summary + [
            'avgWaitMinutes' => $this->average($waits),
            'avgConsultationMinutes' => $this->average($consultations),
        ];
    }

    private function minutesBetween(CarbonInterface $from, CarbonInterface $to): float
    {
        return ($to->getTimestamp() - $from->getTimestamp()) / 60;
    }

    /** @param list<float> $values */
    private function average(array $values): ?float
    {
        if ($values === []) {
            return null;
        }

        return round(array_sum($values) / count($values), 1);
    }
}
