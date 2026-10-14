<?php

namespace App\Notifications\Channels;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Models\NotificationLog;
use App\Notifications\OutboxMessage;
use App\Services\Notifications\GatewayResolver;
use App\Services\Notifications\NotificationGateway;
use App\Services\Notifications\NotificationNotConfigured;
use Illuminate\Http\Client\RequestException;

abstract class GatewayChannel
{
    public function __construct(private readonly GatewayResolver $gateways) {}

    abstract protected function channel(): NotificationChannel;

    /** Name passed to routeNotificationFor() to find the recipient address. */
    abstract protected function route(): string;

    /** @return string provider message id */
    abstract protected function deliver(NotificationGateway $gateway, string $to, NotificationLog $log): string;

    public function send(object $notifiable, OutboxMessage $notification): void
    {
        $log = $notification->logFor($this->channel());
        if ($log === null || $log->status === NotificationStatus::SENT) {
            return;
        }

        $to = $notifiable->routeNotificationFor($this->route(), $notification);
        if (empty($to)) {
            $log->update(['status' => NotificationStatus::FAILED, 'provider_response' => 'No recipient address']);

            return;
        }

        try {
            $id = $this->deliver($this->gateways->for($log->clinic), $to, $log);
        } catch (NotificationNotConfigured $exception) {
            $log->update(['status' => NotificationStatus::FAILED, 'provider_response' => $exception->getMessage()]);

            return;
        } catch (\Throwable $exception) {
            $log->update(['status' => NotificationStatus::FAILED, 'provider_response' => $this->describe($exception)]);

            throw $exception;
        }

        $log->update(['status' => NotificationStatus::SENT, 'provider_response' => $id, 'sent_at' => now()]);
    }

    private function describe(\Throwable $exception): string
    {
        if ($exception instanceof RequestException) {
            // Twilio explains the problem in JSON, e.g. {"code": 21608, "message": "...unverified number..."}.
            $error = $exception->response->json();
            $message = is_array($error) && isset($error['message'])
                ? sprintf('Twilio error %s: %s', $error['code'] ?? $exception->response->status(), $error['message'])
                : $exception->response->status().' '.$exception->response->body();
        } else {
            $message = $exception->getMessage();
        }

        return mb_substr($message, 0, 1000);
    }
}
