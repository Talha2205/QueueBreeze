<?php

namespace App\Services\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Jobs\SendSmsJob;
use App\Models\Clinic;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Models\User;
use App\Notifications\OutboxMessage;

/** Writes delivery log rows and hands them to the right sender: the SMS job, the push notification, or staff (WhatsApp). */
final class NotificationDispatcher
{
    public function push(QueueEntry $entry, NotificationType $type, string $body): void
    {
        $log = $this->log($entry->clinic_id, NotificationChannel::PUSH, $type, $body, $entry, null, null, NotificationStatus::QUEUED);

        $entry->notify(new OutboxMessage([NotificationChannel::PUSH->value => $log->id]));
    }

    /**
     * A message written by staff. WhatsApp is logged as sent by staff, since they send it themselves from the link.
     */
    public function manual(Clinic $clinic, User $sender, NotificationChannel $channel, string $body, ?QueueEntry $entry, ?string $phone): NotificationLog
    {
        $status = $channel === NotificationChannel::WHATSAPP ? NotificationStatus::SENT_MANUAL : NotificationStatus::QUEUED;
        $log = $this->log($clinic->id, $channel, NotificationType::MANUAL, $body, $entry, $phone, $sender, $status);

        $this->deliver($log);

        return $log;
    }

    /** Sends a failed SMS or push again on the same log row, so its attempts keep counting. */
    public function retry(NotificationLog $log): void
    {
        if ($log->status !== NotificationStatus::FAILED || $log->channel === NotificationChannel::WHATSAPP) {
            throw new \LogicException('Only failed SMS and push messages can be retried.');
        }

        $log->update(['status' => NotificationStatus::QUEUED]);
        $this->deliver($log);
    }

    private function deliver(NotificationLog $log): void
    {
        match ($log->channel) {
            NotificationChannel::SMS => SendSmsJob::dispatch($log->id),
            NotificationChannel::PUSH => $log->queueEntry?->notify(new OutboxMessage([NotificationChannel::PUSH->value => $log->id])),
            NotificationChannel::WHATSAPP => null,
        };
    }

    private function log(int $clinicId, NotificationChannel $channel, NotificationType $type, string $body, ?QueueEntry $entry, ?string $phone, ?User $sender, NotificationStatus $status): NotificationLog
    {
        return NotificationLog::create([
            'clinic_id' => $clinicId,
            'queue_entry_id' => $entry?->id,
            'user_id' => $sender?->id,
            'channel' => $channel,
            'type' => $type,
            'recipient' => $channel === NotificationChannel::PUSH
                ? mb_substr((string) $entry?->fcm_token, 0, 8).'…'
                : (string) ($phone ?? $entry?->patient_phone),
            'body' => $body,
            'status' => $status,
            'sent_at' => $status === NotificationStatus::SENT_MANUAL ? now() : null,
        ]);
    }
}
