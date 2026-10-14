<?php

namespace App\Services\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Models\Clinic;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Models\User;
use App\Notifications\OutboxMessage;
use Illuminate\Support\Facades\Notification;

/** Writes the delivery log rows for a message and hands them to the queued OutboxMessage. */
final class NotificationDispatcher
{
    public function queueUpdate(QueueEntry $entry, NotificationType $type, string $body): void
    {
        $channels = [];
        if ($entry->patient_phone !== null && $entry->notification_channel !== null) {
            $channels[] = $entry->notification_channel;
        }
        if ($entry->fcm_token !== null) {
            $channels[] = NotificationChannel::PUSH;
        }
        if ($channels === []) {
            return;
        }

        $alreadyNotified = NotificationLog::where('queue_entry_id', $entry->id)
            ->where('type', $type)
            ->whereIn('status', [NotificationStatus::SENT, NotificationStatus::QUEUED])
            ->exists();
        if ($alreadyNotified) {
            return;
        }

        $this->send($entry, $entry->clinic, $channels, $type, $body, $entry, null, null);
    }

    public function manual(Clinic $clinic, User $sender, NotificationChannel $channel, string $body, ?QueueEntry $entry, ?string $phone): void
    {
        $notifiable = $entry ?? Notification::route('twilio', $phone);

        $this->send($notifiable, $clinic, [$channel], NotificationType::MANUAL, $body, $entry, $phone, $sender);
    }

    public function resend(NotificationLog $log, User $sender): void
    {
        $entry = $log->queueEntry;
        $phone = $log->channel === NotificationChannel::PUSH ? null : ($entry?->patient_phone ?? $log->recipient);
        $notifiable = $entry ?? Notification::route('twilio', $phone);

        $this->send($notifiable, $log->clinic, [$log->channel], $log->type, $log->body, $entry, $phone, $sender);
    }

    /** @param list<NotificationChannel> $channels */
    private function send(object $notifiable, Clinic $clinic, array $channels, NotificationType $type, string $body, ?QueueEntry $entry, ?string $phone, ?User $sender): void
    {
        $logIds = [];
        foreach ($channels as $channel) {
            $logIds[$channel->value] = NotificationLog::create([
                'clinic_id' => $clinic->id,
                'queue_entry_id' => $entry?->id,
                'user_id' => $sender?->id,
                'channel' => $channel,
                'type' => $type,
                'recipient' => $this->recipient($channel, $entry, $phone),
                'body' => $body,
                'status' => NotificationStatus::QUEUED,
            ])->id;
        }

        // One notification per channel: with the sync queue a failing channel must not stop the others.
        $failure = null;
        foreach ($logIds as $channel => $logId) {
            try {
                $notifiable->notify(new OutboxMessage([$channel => $logId]));
            } catch (\Throwable $exception) {
                $failure ??= $exception;
            }
        }

        if ($failure !== null) {
            throw $failure;
        }
    }

    private function recipient(NotificationChannel $channel, ?QueueEntry $entry, ?string $phone): string
    {
        if ($channel === NotificationChannel::PUSH) {
            return mb_substr((string) $entry?->fcm_token, 0, 8).'…';
        }

        return (string) ($phone ?? $entry?->patient_phone);
    }
}
