<?php

namespace App\Services\Queue;

use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use App\Enums\QueueAction;
use App\Enums\QueueSource;
use App\Enums\QueueStatus;
use App\Enums\RecallPlacement;
use App\Exceptions\Queue\ConsultationInProgress;
use App\Exceptions\Queue\DoctorUnavailable;
use App\Exceptions\Queue\DuplicateToken;
use App\Exceptions\Queue\InvalidQueueTransition;
use App\Models\Doctor;
use App\Models\QueueEntry;
use App\Models\User;
use App\Services\Notifications\NotificationDispatcher;
use App\Services\Notifications\QueueMessageFactory;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Every change to a doctor's line runs through mutate(): one transaction holding the doctor row lock,
 * then "approaching" flags, then patient notifications once the transaction has committed.
 */
final class QueueService
{
    public function __construct(
        private readonly QueueDateProvider $dates,
        private readonly PriorityPlacer $placer,
        private readonly QueueReader $reader,
        private readonly QueueMessageFactory $messages,
        private readonly NotificationDispatcher $notifications,
    ) {}

    public function joinOnline(Doctor $doctor, string $name, string $phone, NotificationChannel $channel): QueueEntry
    {
        if (! $doctor->is_active || ! $doctor->is_available_today || ! $doctor->clinic->is_active) {
            throw new DoctorUnavailable('This doctor is not accepting online tokens right now.');
        }

        $date = $this->dates->today();

        return $this->mutate($doctor, $date, function (array &$pending) use ($doctor, $date, $name, $phone, $channel): QueueEntry {
            $existing = QueueEntry::where('doctor_id', $doctor->id)
                ->where('queue_date', $date->toDateString())
                ->where('patient_phone', $phone)
                ->whereIn('status', [QueueStatus::WAITING, QueueStatus::CALLED, QueueStatus::IN_PROGRESS, QueueStatus::SKIPPED])
                ->first();
            if ($existing !== null) {
                throw new DuplicateToken($existing);
            }

            $entry = $this->createEntry($doctor, $date, $name, QueueSource::ONLINE, ['patient_phone' => $phone, 'notification_channel' => $channel]);
            $this->record($entry, QueueAction::JOINED, null);
            $this->insertInLine($entry, $doctor, $date, fn (array $line): int => count($line));
            $pending[] = [$entry, NotificationType::JOINED];

            return $entry;
        });
    }

    public function addStaffEntry(Doctor $doctor, User $actor, string $name, ?string $phone, ?NotificationChannel $channel, ?string $priorityReason): QueueEntry
    {
        if (! $doctor->is_active) {
            throw new DoctorUnavailable('This doctor is inactive.');
        }

        $date = $this->dates->today();

        return $this->mutate($doctor, $date, function (array &$pending) use ($doctor, $date, $actor, $name, $phone, $channel, $priorityReason): QueueEntry {
            $entry = $this->createEntry($doctor, $date, $name, QueueSource::WALK_IN, [
                'patient_phone' => $phone,
                'notification_channel' => $phone ? $channel : null,
                'checked_in' => true,
                'checked_in_at' => now(),
            ]);

            if ($priorityReason !== null) {
                $entry->update(['is_priority' => true, 'priority_reason' => $priorityReason, 'priority_marked_by' => $actor->id]);
                $this->record($entry, QueueAction::PRIORITY_ADDED, $actor);
                $this->insertInLine($entry, $doctor, $date, $this->priorityIndexer($doctor));
            } else {
                $this->record($entry, QueueAction::WALK_IN_ADDED, $actor);
                $this->insertInLine($entry, $doctor, $date, fn (array $line): int => count($line));
            }

            if ($entry->patient_phone !== null) {
                $pending[] = [$entry, NotificationType::JOINED];
            }

            return $entry;
        });
    }

    public function markPriority(QueueEntry $entry, string $reason, User $actor): void
    {
        $this->mutate($entry->doctor, $entry->queue_date, function () use ($entry, $reason, $actor): void {
            $this->assertStatus($entry, QueueStatus::WAITING, 'mark priority for');
            $entry->update(['is_priority' => true, 'priority_reason' => $reason, 'priority_marked_by' => $actor->id]);
            $this->record($entry, QueueAction::PRIORITY_MARKED, $actor);
            $this->insertInLine($entry, $entry->doctor, $entry->queue_date, $this->priorityIndexer($entry->doctor));
        }, $entry);
    }

    public function callNext(Doctor $doctor, User $actor): ?QueueEntry
    {
        $date = $this->dates->today();

        return $this->mutate($doctor, $date, function (array &$pending) use ($doctor, $date, $actor): ?QueueEntry {
            $next = $this->nextWaiting($doctor, $date);
            if ($next !== null) {
                $this->markCalled($next, $actor, $pending);
            }

            return $next;
        });
    }

    public function call(QueueEntry $entry, User $actor): void
    {
        $this->mutate($entry->doctor, $entry->queue_date, function (array &$pending) use ($entry, $actor): void {
            $this->markCalled($entry, $actor, $pending);
        }, $entry);
    }

    public function start(QueueEntry $entry, User $actor): void
    {
        $this->mutate($entry->doctor, $entry->queue_date, function () use ($entry, $actor): void {
            if (QueueEntry::inProgressFor($entry->doctor, $entry->queue_date) !== null) {
                throw new ConsultationInProgress('Another patient is already in consultation with this doctor.');
            }

            $this->transition($entry, QueueStatus::IN_PROGRESS, QueueAction::STARTED, $actor, ['started_at' => now()]);
        }, $entry);
    }

    public function complete(QueueEntry $entry, User $actor): void
    {
        $this->mutate($entry->doctor, $entry->queue_date, function () use ($entry, $actor): void {
            $this->transition($entry, QueueStatus::COMPLETED, QueueAction::COMPLETED, $actor, ['completed_at' => now()]);
        }, $entry);
    }

    public function skip(QueueEntry $entry, User $actor): void
    {
        $this->mutate($entry->doctor, $entry->queue_date, function () use ($entry, $actor): void {
            $this->transition($entry, QueueStatus::SKIPPED, QueueAction::SKIPPED, $actor, ['skipped_at' => now()]);
        }, $entry);
    }

    public function recall(QueueEntry $entry, User $actor): void
    {
        $this->mutate($entry->doctor, $entry->queue_date, function () use ($entry, $actor): void {
            $this->transition($entry, QueueStatus::WAITING, QueueAction::RECALLED, $actor);
            $afterCurrent = $entry->clinic->recall_placement === RecallPlacement::AFTER_CURRENT;
            $this->insertInLine($entry, $entry->doctor, $entry->queue_date, fn (array $line): int => $this->placer->recallIndex($line, $afterCurrent));
        }, $entry);
    }

    public function cancel(QueueEntry $entry, ?User $actor): void
    {
        $this->mutate($entry->doctor, $entry->queue_date, function () use ($entry, $actor): void {
            $this->transition($entry, QueueStatus::CANCELLED, QueueAction::CANCELLED, $actor);
        }, $entry);
    }

    public function checkIn(QueueEntry $entry, User $actor): void
    {
        if (! $entry->status->isActive() || $entry->checked_in) {
            return;
        }

        $this->mutate($entry->doctor, $entry->queue_date, function () use ($entry, $actor): void {
            if (! $entry->status->isActive() || $entry->checked_in) {
                return;
            }

            $entry->update(['checked_in' => true, 'checked_in_at' => now()]);
            $this->record($entry, QueueAction::CHECKED_IN, $actor);
        }, $entry);
    }

    public function setDoctorAvailability(Doctor $doctor, bool $available): void
    {
        $doctor->update(['is_available_today' => $available]);
    }

    /** Cancels the line (waiting and called patients) left over at the end of a day. */
    public function closeDay(CarbonInterface $date): int
    {
        return DB::transaction(function () use ($date): int {
            $leftover = QueueEntry::where('queue_date', $date->toDateString())
                ->whereIn('status', [QueueStatus::WAITING, QueueStatus::CALLED])
                ->get();

            foreach ($leftover as $entry) {
                $this->transition($entry, QueueStatus::CANCELLED, QueueAction::CANCELLED, null);
            }

            return $leftover->count();
        });
    }

    /**
     * @template T
     *
     * @param  \Closure(array<int, array{0: QueueEntry, 1: NotificationType}>): T  $change
     * @return T
     */
    private function mutate(Doctor $doctor, CarbonInterface $date, \Closure $change, ?QueueEntry $entry = null): mixed
    {
        $pending = [];

        $result = DB::transaction(function () use ($doctor, $date, $change, $entry, &$pending) {
            Doctor::whereKey($doctor->id)->lockForUpdate()->first();
            // The entry was loaded before the lock; another request may have changed it meanwhile.
            $entry?->refresh();
            $result = $change($pending);

            foreach ($this->flagApproaching($doctor, $date) as $approaching) {
                $pending[] = [$approaching, NotificationType::APPROACHING];
            }

            return $result;
        });

        foreach ($pending as [$notified, $type]) {
            $this->notify($notified, $type);
        }

        return $result;
    }

    /** Notification problems are logged against the message; they never undo a queue change. */
    private function notify(QueueEntry $entry, NotificationType $type): void
    {
        try {
            $status = $this->reader->patientStatus($entry);
            $body = $this->messages->build($entry, $type, $status['position'] ?? 0, $status['waitText']);
            $this->notifications->queueUpdate($entry, $type, $body);
        } catch (\Throwable $exception) {
            report($exception);
        }
    }

    /** @param array<int, array{0: QueueEntry, 1: NotificationType}> $pending */
    private function markCalled(QueueEntry $entry, User $actor, array &$pending): void
    {
        $this->transition($entry, QueueStatus::CALLED, QueueAction::CALLED, $actor, ['called_at' => now()]);
        // The dispatcher decides whether the patient is reachable (phone or browser push).
        $pending[] = [$entry, NotificationType::CALLED];
    }

    private function nextWaiting(Doctor $doctor, CarbonInterface $date): ?QueueEntry
    {
        $waiting = QueueEntry::queuedFor($doctor, $date)->where('status', QueueStatus::WAITING)->values();

        if ($doctor->clinic->prefer_checked_in) {
            $checkedIn = $waiting->firstWhere('checked_in', true);
            if ($checkedIn !== null) {
                return $checkedIn;
            }
        }

        return $waiting->first();
    }

    /** @param array<string, mixed> $attributes */
    private function createEntry(Doctor $doctor, CarbonInterface $date, string $name, QueueSource $source, array $attributes): QueueEntry
    {
        $sequence = (int) QueueEntry::where('doctor_id', $doctor->id)->where('queue_date', $date->toDateString())->max('sequence') + 1;

        return QueueEntry::create($attributes + [
            'clinic_id' => $doctor->clinic_id,
            'doctor_id' => $doctor->id,
            'queue_date' => $date,
            'sequence' => $sequence,
            'token_number' => sprintf('%s%03d', $doctor->token_prefix, $sequence),
            'patient_name' => $name,
            'source' => $source,
            'joined_at' => now(),
        ]);
    }

    /** @param \Closure(list<QueueEntry>): int $indexFor */
    private function insertInLine(QueueEntry $entry, Doctor $doctor, CarbonInterface $date, \Closure $indexFor): void
    {
        $line = QueueEntry::queuedFor($doctor, $date)->reject(fn (QueueEntry $candidate) => $candidate->id === $entry->id)->values()->all();

        array_splice($line, $indexFor($line), 0, [$entry]);

        foreach ($line as $index => $ordered) {
            if ($ordered->sort_order !== $index + 1) {
                $ordered->update(['sort_order' => $index + 1]);
            }
        }
    }

    /** @return \Closure(list<QueueEntry>): int */
    private function priorityIndexer(Doctor $doctor): \Closure
    {
        $clinic = $doctor->clinic;

        return fn (array $line): int => $this->placer->priorityIndex($line, $clinic->priority_rule, $clinic->priority_after_n);
    }

    /** @param array<string, mixed> $attributes */
    private function transition(QueueEntry $entry, QueueStatus $target, QueueAction $action, ?User $actor, array $attributes = []): void
    {
        if (! $entry->status->canTransitionTo($target)) {
            throw new InvalidQueueTransition(sprintf('Token %s cannot move from %s to %s.', $entry->token_number, $entry->status->label(), $target->label()));
        }

        $entry->update(['status' => $target] + $attributes);
        $this->record($entry, $action, $actor);
    }

    private function assertStatus(QueueEntry $entry, QueueStatus $expected, string $operation): void
    {
        if ($entry->status !== $expected) {
            throw new InvalidQueueTransition(sprintf('Cannot %s token %s while it is %s.', $operation, $entry->token_number, $entry->status->label()));
        }
    }

    private function record(QueueEntry $entry, QueueAction $action, ?User $actor): void
    {
        $entry->events()->create(['action' => $action, 'user_id' => $actor?->id]);
    }

    /** @return list<QueueEntry> waiting patients newly within the clinic's notify threshold */
    private function flagApproaching(Doctor $doctor, CarbonInterface $date): array
    {
        $threshold = $doctor->clinic->notify_threshold;
        $flagged = [];

        foreach (QueueEntry::queuedFor($doctor, $date)->take($threshold) as $entry) {
            if ($entry->status !== QueueStatus::WAITING || $entry->approaching_notified) {
                continue;
            }

            $entry->update(['approaching_notified' => true]);
            $flagged[] = $entry;
        }

        return $flagged;
    }
}
