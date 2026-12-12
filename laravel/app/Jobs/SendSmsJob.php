<?php

namespace App\Jobs;

use App\Contracts\SmsSender;
use App\Enums\NotificationStatus;
use App\Models\NotificationLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** Sends one notification_logs row through the SMS gateway and records the outcome on that row. */
class SendSmsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120, 300];

    public function __construct(public readonly int $logId)
    {
        $this->onQueue('notifications');
        $this->afterCommit();
    }

    public function handle(SmsSender $sender): void
    {
        $log = NotificationLog::find($this->logId);
        if ($log === null || $log->status === NotificationStatus::SENT) {
            return;
        }

        $log->increment('attempts');
        $result = $sender->send($log->recipient, $log->body);

        if ($result->ok) {
            $log->update(['status' => NotificationStatus::SENT, 'provider_response' => $result->response, 'sent_at' => now()]);

            return;
        }

        $log->update(['status' => NotificationStatus::FAILED, 'provider_response' => $result->response]);

        // Throwing lets the queue retry with the backoff above; the row stays FAILED if every attempt fails.
        throw new \RuntimeException("SMS {$log->id} failed: {$result->response}");
    }
}
