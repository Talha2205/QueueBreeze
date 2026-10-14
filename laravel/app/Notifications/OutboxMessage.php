<?php

namespace App\Notifications;

use App\Enums\NotificationChannel;
use App\Models\NotificationLog;
use App\Notifications\Channels\FcmChannel;
use App\Notifications\Channels\TwilioSmsChannel;
use App\Notifications\Channels\TwilioWhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Delivers notification_logs rows that were written up front as QUEUED.
 * Each channel sends its own row, so a queue retry updates that row instead of adding new ones.
 */
class OutboxMessage extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 60];

    private const CHANNEL_CLASSES = [
        'SMS' => TwilioSmsChannel::class,
        'WHATSAPP' => TwilioWhatsAppChannel::class,
        'PUSH' => FcmChannel::class,
    ];

    /** @param array<string, int> $logIds notification channel value => notification_logs id */
    public function __construct(public readonly array $logIds)
    {
        $this->afterCommit();
    }

    /** @return list<class-string> */
    public function via(object $notifiable): array
    {
        return array_map(fn (string $channel) => self::CHANNEL_CLASSES[$channel], array_keys($this->logIds));
    }

    public function logFor(NotificationChannel $channel): ?NotificationLog
    {
        $id = $this->logIds[$channel->value] ?? null;

        return $id === null ? null : NotificationLog::find($id);
    }
}
