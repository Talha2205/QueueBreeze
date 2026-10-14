<?php

namespace App\Services\Notifications;

use Illuminate\Support\Facades\Http;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

/** Sends SMS and WhatsApp through the Twilio REST API and push through Firebase Cloud Messaging. */
final class LiveGateway implements NotificationGateway
{
    public function sendSms(string $toE164, string $body): string
    {
        return $this->twilio($toE164, (string) config('services.twilio.sms_from'), $body);
    }

    public function sendWhatsApp(string $toE164, string $body): string
    {
        return $this->twilio(
            $this->whatsAppAddress($toE164),
            $this->whatsAppAddress((string) config('services.twilio.whatsapp_from')),
            $body,
        );
    }

    public function sendPush(string $fcmToken, string $title, string $body): string
    {
        $credentials = config('firebase.projects.app.credentials');
        if (! is_string($credentials) || $credentials === '' || ! is_file($credentials)) {
            throw new NotificationNotConfigured('Firebase not configured');
        }

        $result = app(Messaging::class)->send(
            CloudMessage::new()->toToken($fcmToken)->withNotification(Notification::create($title, $body)),
        );

        return (string) ($result['name'] ?? 'accepted');
    }

    private function twilio(string $to, string $from, string $body): string
    {
        $sid = config('services.twilio.sid');
        $token = config('services.twilio.token');
        if (empty($sid) || empty($token) || $from === '' || $from === 'whatsapp:') {
            throw new NotificationNotConfigured('Twilio not configured');
        }

        return (string) Http::asForm()
            ->withBasicAuth($sid, $token)
            ->timeout(10)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'To' => $to,
                'From' => $from,
                'Body' => $body,
            ])
            ->throw()
            ->json('sid', 'accepted');
    }

    private function whatsAppAddress(string $number): string
    {
        return str_starts_with($number, 'whatsapp:') ? $number : 'whatsapp:'.$number;
    }
}
