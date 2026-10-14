<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\Queue\PatientCalled;
use App\Events\Queue\PatientCancelled;
use App\Events\Queue\PatientJoined;
use App\Events\Queue\PatientRecalled;
use App\Events\Queue\PatientSkipped;
use App\Events\Queue\QueueMoved;
use App\Services\Notifications\QueueNotifier;
use Carbon\CarbonImmutable;

/** Turns queue events into patient messages. A failure here is reported, never thrown back at the queue action. */
final class SendQueueNotification
{
    public function __construct(private readonly QueueNotifier $notifier) {}

    public function handleJoined(PatientJoined $event): void
    {
        $this->safely(fn () => $this->notifier->notify($event->entry, NotificationType::JOINED));
    }

    public function handleCalled(PatientCalled $event): void
    {
        $this->safely(fn () => $this->notifier->notify($event->entry, NotificationType::CALLED));
    }

    public function handleSkipped(PatientSkipped $event): void
    {
        $this->safely(fn () => $this->notifier->notify($event->entry, NotificationType::SKIPPED));
    }

    public function handleRecalled(PatientRecalled $event): void
    {
        $this->safely(fn () => $this->notifier->notify($event->entry, NotificationType::RECALLED));
    }

    public function handleCancelled(PatientCancelled $event): void
    {
        $this->safely(fn () => $this->notifier->notify($event->entry, NotificationType::CANCELLED));
    }

    public function handleMoved(QueueMoved $event): void
    {
        $this->safely(fn () => $this->notifier->checkApproaching($event->doctorId, CarbonImmutable::parse($event->date)));
    }

    private function safely(\Closure $send): void
    {
        try {
            $send();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
