<?php

namespace App\Tests\Service\Notification;

use App\Enum\NotificationChannel;
use App\Enum\NotificationProvider;
use App\Service\Notification\NotificationSender;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\Notifier\Bridge\Twilio\TwilioTransport;
use Symfony\Component\Notifier\Texter;
use Symfony\Component\Notifier\Transport\Transports;

final class NotificationSenderTest extends TestCase
{
    private const SMS_FROM = '+15005550006';
    private const WHATSAPP_FROM = 'whatsapp:+14155238886';

    /** @var list<array{url: string, body: array<string, string>}> */
    private array $requests = [];

    public function testSmsGoesToThePlainNumberFromTheSmsSender(): void
    {
        $id = $this->sender()->send('+923001234567', NotificationChannel::SMS, NotificationProvider::TWILIO, 'Token A001 confirmed.');

        self::assertSame('SM123', $id);
        self::assertSame(['From' => self::SMS_FROM, 'To' => '+923001234567', 'Body' => 'Token A001 confirmed.'], $this->requests[0]['body']);
        self::assertStringEndsWith('/Accounts/ACtest/Messages.json', $this->requests[0]['url']);
    }

    public function testWhatsAppUsesWhatsAppAddressesOnBothEnds(): void
    {
        $this->sender()->send('+923001234567', NotificationChannel::WHATSAPP, NotificationProvider::TWILIO, 'Your turn is approaching.');

        self::assertSame(['From' => self::WHATSAPP_FROM, 'To' => 'whatsapp:+923001234567', 'Body' => 'Your turn is approaching.'], $this->requests[0]['body']);
    }

    private function sender(): NotificationSender
    {
        $client = new MockHttpClient(function (string $method, string $url, array $options): JsonMockResponse {
            parse_str($options['body'], $body);
            $this->requests[] = ['url' => $url, 'body' => $body];

            return new JsonMockResponse(['sid' => 'SM123'], ['http_code' => 201]);
        });

        $texter = new Texter(new Transports(['twilio' => new TwilioTransport('ACtest', 'secret', self::SMS_FROM, $client)]));

        return new NotificationSender($texter, self::WHATSAPP_FROM);
    }
}
