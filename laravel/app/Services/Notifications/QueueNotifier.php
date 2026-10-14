<?php

namespace App\Services\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\QueueStatus;
use App\Jobs\SendSmsJob;
use App\Models\Doctor;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use Carbon\CarbonInterface;

/**
 * Decides who hears about a queue change and on which channel:
 * SMS goes out automatically through the gateway, WhatsApp waits on the dashboard for staff to send, push goes alongside.
 */
final class QueueNotifier
{
    public function __construct(
        private readonly MessageRenderer $renderer,
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function notify(QueueEntry $entry, NotificationType $type): void
    {
        $entry->refresh();
        $hasPhone = $entry->patient_phone !== null && $entry->notification_channel !== null;
        if (! $hasPhone && $entry->fcm_token === null) {
            return;
        }

        // "Approaching" is guarded by its flag instead, so it can be sent again after a recall.
        if ($type !== NotificationType::APPROACHING && $this->alreadyNotified($entry, $type)) {
            return;
        }

        if ($hasPhone) {
            $this->sendToPhone($entry, $type, $entry->notification_channel);
        }

        if ($entry->fcm_token !== null && ($body = $this->renderer->render($entry, $type, NotificationChannel::PUSH)) !== null) {
            $this->dispatcher->push($entry, $type, $body);
        }
    }

    /** Tells waiting patients who have just come within the clinic's threshold that their turn is near. */
    public function checkApproaching(int $doctorId, CarbonInterface $date): void
    {
        $doctor = Doctor::with('clinic')->find($doctorId);
        if ($doctor === null) {
            return;
        }

        foreach (QueueEntry::queuedFor($doctor, $date)->take($doctor->clinic->notify_threshold) as $entry) {
            if ($entry->status !== QueueStatus::WAITING || $entry->approaching_notified) {
                continue;
            }

            // Claim the flag atomically so two requests moving the line at once cannot both send it.
            $claimed = QueueEntry::whereKey($entry->id)->where('approaching_notified', false)->update(['approaching_notified' => true]);
            if ($claimed === 1) {
                $this->notify($entry, NotificationType::APPROACHING);
            }
        }
    }

    private function sendToPhone(QueueEntry $entry, NotificationType $type, NotificationChannel $channel): void
    {
        $body = $this->renderer->render($entry, $type, $channel);
        if ($body === null) {
            return;
        }

        $log = NotificationLog::create([
            'clinic_id' => $entry->clinic_id,
            'queue_entry_id' => $entry->id,
            'channel' => $channel,
            'type' => $type,
            'recipient' => $entry->patient_phone,
            'body' => $body,
            'status' => $channel === NotificationChannel::SMS ? NotificationStatus::QUEUED : NotificationStatus::PENDING_MANUAL,
        ]);

        if ($channel === NotificationChannel::SMS) {
            SendSmsJob::dispatch($log->id);
        }
    }

    private function alreadyNotified(QueueEntry $entry, NotificationType $type): bool
    {
        return NotificationLog::where('queue_entry_id', $entry->id)
            ->where('type', $type)
            ->where('status', '!=', NotificationStatus::FAILED)
            ->exists();
    }
}
