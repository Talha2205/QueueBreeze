<?php

namespace App\Services\Queue;

use App\Enums\QueueStatus;
use App\Models\Doctor;
use App\Models\QueueEntry;
use Carbon\CarbonInterface;

final class QueueReader
{
    private const ROW_ORDER = [
        'IN_PROGRESS' => 0,
        'WAITING' => 1,
        'CALLED' => 1,
        'SKIPPED' => 2,
        'COMPLETED' => 3,
        'CANCELLED' => 4,
    ];

    public function __construct(private readonly WaitTimeCalculator $waitTimes) {}

    /** @return array{position: ?int, ahead: int, waitLow: int, waitHigh: int, waitText: string, nowServing: ?string} */
    public function patientStatus(QueueEntry $entry): array
    {
        $doctor = $entry->doctor;
        $queued = QueueEntry::queuedFor($doctor, $entry->queue_date);

        $index = $queued->search(fn (QueueEntry $candidate) => $candidate->id === $entry->id);
        $position = $index === false ? null : $index + 1;
        $ahead = $index === false ? 0 : $index;

        [$low, $high] = $this->waitTimes->range($ahead, $doctor->avg_consultation_minutes, $doctor->clinic->wait_range_buffer_percent);

        return [
            'position' => $position,
            'ahead' => $ahead,
            'waitLow' => $low,
            'waitHigh' => $high,
            'waitText' => $this->waitTimes->format($low, $high),
            'nowServing' => $this->nowServingToken($doctor, $entry->queue_date, $queued->all()),
        ];
    }

    /** @return array{nowServing: ?string, waitingCount: int, waitText: string} */
    public function doctorSummary(Doctor $doctor, CarbonInterface $date): array
    {
        $queued = QueueEntry::queuedFor($doctor, $date);

        [$low, $high] = $this->waitTimes->range($queued->count(), $doctor->avg_consultation_minutes, $doctor->clinic->wait_range_buffer_percent);

        return [
            'nowServing' => $this->nowServingToken($doctor, $date, $queued->all()),
            'waitingCount' => $queued->where('status', QueueStatus::WAITING)->count(),
            'waitText' => $this->waitTimes->format($low, $high),
        ];
    }

    /** @return list<array{entry: QueueEntry, position: ?int}> in-progress first, then the line, then skipped and finished */
    public function doctorRows(Doctor $doctor, CarbonInterface $date): array
    {
        $positions = [];
        foreach (QueueEntry::queuedFor($doctor, $date) as $index => $queued) {
            $positions[$queued->id] = $index + 1;
        }

        $all = QueueEntry::where('doctor_id', $doctor->id)
            ->where('queue_date', $date->toDateString())
            ->get()
            ->sort(fn (QueueEntry $a, QueueEntry $b) => [self::ROW_ORDER[$a->status->value], $a->sort_order, $a->id]
                <=> [self::ROW_ORDER[$b->status->value], $b->sort_order, $b->id]);

        return $all->map(fn (QueueEntry $entry) => ['entry' => $entry, 'position' => $positions[$entry->id] ?? null])->values()->all();
    }

    /**
     * Everyone in the clinic who is not finished for the day, in the order they joined.
     *
     * @return list<array{entry: QueueEntry, position: ?int, waitText: ?string}>
     */
    public function openRows(int $clinicId, CarbonInterface $date): array
    {
        $entries = QueueEntry::with('doctor.clinic')
            ->where('clinic_id', $clinicId)
            ->where('queue_date', $date->toDateString())
            ->whereNotIn('status', [QueueStatus::COMPLETED, QueueStatus::CANCELLED])
            ->orderBy('id')
            ->get();

        $positions = [];
        foreach ($entries->filter(fn (QueueEntry $entry) => $entry->status->isQueued())->groupBy('doctor_id') as $line) {
            // Same order as QueueEntry::queuedFor(), without one query per doctor.
            foreach ($line->sortBy([['sort_order', 'asc'], ['id', 'asc']])->values() as $index => $entry) {
                $positions[$entry->id] = $index + 1;
            }
        }

        return $entries->map(function (QueueEntry $entry) use ($positions): array {
            $position = $positions[$entry->id] ?? null;
            if ($position === null) {
                return ['entry' => $entry, 'position' => null, 'waitText' => null];
            }

            $doctor = $entry->doctor;
            [$low, $high] = $this->waitTimes->range($position - 1, $doctor->avg_consultation_minutes, $doctor->clinic->wait_range_buffer_percent);

            return ['entry' => $entry, 'position' => $position, 'waitText' => $this->waitTimes->format($low, $high)];
        })->all();
    }

    /** @param list<QueueEntry> $queued */
    private function nowServingToken(Doctor $doctor, CarbonInterface $date, array $queued): ?string
    {
        $inProgress = QueueEntry::inProgressFor($doctor, $date);
        if ($inProgress !== null) {
            return $inProgress->token_number;
        }

        foreach ($queued as $entry) {
            if ($entry->status === QueueStatus::CALLED) {
                return $entry->token_number;
            }
        }

        return null;
    }
}
