<?php

namespace App\Services\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\QueueAction;
use App\Enums\QueueStatus;
use App\Jobs\SendSmsJob;
use App\Models\Doctor;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use Carbon\CarbonInterface;

/**
 * Decides who hears about a queue change and on which channel.
 *
 * The phone (SMS or WhatsApp) is used once per visit, for "your turn is approaching": each of those messages can cost money.
 * Everything else, the confirmation included, is on the patient's live token page, with browser push alongside for free.
 * SMS goes out automatically through the gateway, WhatsApp waits on the dashboard for staff to send.
 */
final class QueueNotifier
{
    /** The only automatic messages sent to the phone. Staff can still send any message by hand. */
    private const PHONE_TYPES = [NotificationType::APPROACHING];

    /** Queue actions that trigger each message: a patient gets one message per occurrence (e.g. called again after a recall). */
    private const TRIGGERS = [
        'JOINED' => [QueueAction::JOINED, QueueAction::WALK_IN_ADDED, QueueAction::PRIORITY_ADDED],
        'CALLED' => [QueueAction::CALLED],
        'SKIPPED' => [QueueAction::SKIPPED],
        'RECALLED' => [QueueAction::RECALLED],
        'CANCELLED' => [QueueAction::CANCELLED],
    ];

    /** Which waiting WhatsApp messages still make sense for a token in each status; the rest are retired. */
    private const STILL_RELEVANT = [
        'WAITING' => [NotificationType::JOINED, NotificationType::APPROACHING, NotificationType::RECALLED],
        'CALLED' => [NotificationType::CALLED],
        'SKIPPED' => [NotificationType::SKIPPED],
        'IN_PROGRESS' => [],
        'COMPLETED' => [],
        'CANCELLED' => [NotificationType::CANCELLED],
    ];

    public function __construct(
        private readonly MessageRenderer $renderer,
        private readonly NotificationDispatcher $dispatcher,
    ) {}

    public function notify(QueueEntry $entry, NotificationType $type): void
    {
        $entry->refresh();
        $usesPhone = in_array($type, self::PHONE_TYPES, true) && $entry->patient_phone !== null && $entry->notification_channel !== null;
        if (! $usesPhone && $entry->fcm_token === null) {
            return;
        }

        // "Approaching" is guarded by its flag instead, so it can be sent again after a recall.
        if ($type !== NotificationType::APPROACHING && $this->alreadyPushed($entry, $type)) {
            return;
        }

        // Each channel on its own: with an inline (sync) queue a dead SMS gateway must not cost the patient their push.
        if ($usesPhone) {
            $this->attempt(fn () => $this->sendToPhone($entry, $type, $entry->notification_channel));
        }

        if ($entry->fcm_token !== null && ($body = $this->renderer->render($entry, $type, NotificationChannel::PUSH)) !== null) {
            $this->attempt(fn () => $this->dispatcher->push($entry, $type, $body));
        }
    }

    /** Tells waiting patients who have just come within the clinic's threshold that their turn is near. */
    public function checkApproaching(int $doctorId, CarbonInterface $date): void
    {
        $this->retireStaleWhatsApp($doctorId, $date);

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
                $this->attempt(fn () => $this->notify($entry, NotificationType::APPROACHING));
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

    /**
     * WhatsApp messages wait for staff, so by the time they look the patient may have moved on
     * ("please come in" to someone already with the doctor). Those are dismissed instead of sent.
     */
    private function retireStaleWhatsApp(int $doctorId, CarbonInterface $date): void
    {
        $pending = NotificationLog::with('queueEntry')
            ->where('status', NotificationStatus::PENDING_MANUAL)
            ->whereHas('queueEntry', fn ($query) => $query->where('doctor_id', $doctorId)->where('queue_date', $date->toDateString()))
            ->get();

        foreach ($pending as $log) {
            $status = $log->queueEntry->status;
            if (! in_array($log->type, self::STILL_RELEVANT[$status->value], true)) {
                NotificationLog::whereKey($log->id)
                    ->where('status', NotificationStatus::PENDING_MANUAL)
                    ->update(['status' => NotificationStatus::DISMISSED, 'provider_response' => 'Not needed any more: token is now '.$status->label()]);
            }
        }
    }

    /** True once the patient has had as many of these messages as the queue action behind it happened (at least one). */
    private function alreadyPushed(QueueEntry $entry, NotificationType $type): bool
    {
        $occurrences = $entry->events()->whereIn('action', self::TRIGGERS[$type->value] ?? [])->count();

        $sent = NotificationLog::where('queue_entry_id', $entry->id)
            ->where('type', $type)
            ->where('channel', NotificationChannel::PUSH)
            ->where('status', '!=', NotificationStatus::FAILED)
            ->count();

        return $sent >= max(1, $occurrences);
    }

    private function attempt(\Closure $send): void
    {
        try {
            $send();
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
