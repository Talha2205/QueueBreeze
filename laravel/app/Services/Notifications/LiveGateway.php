<?php

namespace App\Services\Notifications;

use App\Support\FirebaseCredentials;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

/** Sends browser push through Firebase Cloud Messaging. */
final class LiveGateway implements NotificationGateway
{
    public function sendPush(string $fcmToken, string $title, string $body): string
    {
        if (! FirebaseCredentials::configured()) {
            throw new NotificationNotConfigured('Firebase not configured');
        }

        $result = app(Messaging::class)->send(
            CloudMessage::new()->toToken($fcmToken)->withNotification(Notification::create($title, $body)),
        );

        return (string) ($result['name'] ?? 'accepted');
    }
}
