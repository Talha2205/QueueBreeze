<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationMode;
use App\Models\Clinic;
use App\Services\Notifications\GatewayResolver;
use App\Services\Notifications\LiveGateway;
use App\Services\Notifications\LogGateway;
use App\Services\Notifications\NotificationNotConfigured;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Mockery;
use Tests\TestCase;

class LiveGatewayTest extends TestCase
{
    use RefreshDatabase;

    private const TWILIO_URL = 'https://api.twilio.com/2010-04-01/Accounts/ACtest/Messages.json';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.twilio.sid' => 'ACtest',
            'services.twilio.token' => 'secret',
            'services.twilio.sms_from' => '+15005550006',
            'services.twilio.whatsapp_from' => '+14155238886',
            'firebase.projects.app.credentials' => null,
        ]);
    }

    public function test_sms_posts_plain_numbers_to_twilio(): void
    {
        Http::fake([self::TWILIO_URL => Http::response(['sid' => 'SM123'], 201)]);

        $id = app(LiveGateway::class)->sendSms('+923001234567', 'Token A001 confirmed.');

        $this->assertSame('SM123', $id);
        Http::assertSent(fn (Request $request) => $request->url() === self::TWILIO_URL
            && $request['To'] === '+923001234567'
            && $request['From'] === '+15005550006'
            && $request['Body'] === 'Token A001 confirmed.'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('ACtest:secret')));
    }

    public function test_whatsapp_uses_whatsapp_addresses_on_both_ends(): void
    {
        Http::fake([self::TWILIO_URL => Http::response(['sid' => 'SM456'], 201)]);

        app(LiveGateway::class)->sendWhatsApp('+923001234567', 'Your turn is approaching.');

        Http::assertSent(fn (Request $request) => $request['To'] === 'whatsapp:+923001234567'
            && $request['From'] === 'whatsapp:+14155238886');
    }

    public function test_whatsapp_sender_already_prefixed_is_not_doubled(): void
    {
        config(['services.twilio.whatsapp_from' => 'whatsapp:+14155238886']);
        Http::fake([self::TWILIO_URL => Http::response(['sid' => 'SM456'], 201)]);

        app(LiveGateway::class)->sendWhatsApp('+923001234567', 'Hi');

        Http::assertSent(fn (Request $request) => $request['From'] === 'whatsapp:+14155238886');
    }

    public function test_twilio_error_raises(): void
    {
        Http::fake([self::TWILIO_URL => Http::response(['message' => 'Invalid To number'], 400)]);

        $this->expectException(RequestException::class);

        app(LiveGateway::class)->sendSms('+923001234567', 'Hello');
    }

    public function test_missing_twilio_credentials_raise_not_configured(): void
    {
        config(['services.twilio.sid' => null]);
        Http::fake();

        $this->expectExceptionObject(new NotificationNotConfigured('Twilio is not set up: add TWILIO_SID, TWILIO_TOKEN and the sender numbers to .env'));

        try {
            app(LiveGateway::class)->sendSms('+923001234567', 'Hello');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_push_without_firebase_credentials_raises_not_configured(): void
    {
        $this->expectExceptionObject(new NotificationNotConfigured('Firebase not configured'));

        app(LiveGateway::class)->sendPush('fcm-token', 'Title', 'Body');
    }

    public function test_push_sends_cloud_message_to_token(): void
    {
        $credentials = tempnam(sys_get_temp_dir(), 'fb');
        config(['firebase.projects.app.credentials' => $credentials]);

        $messaging = Mockery::mock(Messaging::class);
        $messaging->shouldReceive('send')->once()->withArgs(function (CloudMessage $message) {
            $payload = $message->jsonSerialize();

            return $payload['token'] === 'fcm-token'
                && $payload['notification']['title'] === 'QueueBreeze'
                && $payload['notification']['body'] === 'You are next';
        })->andReturn(['name' => 'projects/demo/messages/1']);
        $this->app->instance(Messaging::class, $messaging);

        try {
            $this->assertSame('projects/demo/messages/1', app(LiveGateway::class)->sendPush('fcm-token', 'QueueBreeze', 'You are next'));
        } finally {
            unlink($credentials);
        }
    }

    public function test_relative_credentials_path_resolves_from_the_project_root(): void
    {
        $relative = 'storage/app/firebase-test-'.uniqid().'.json';
        file_put_contents(base_path($relative), '{}');
        config(['firebase.projects.app.credentials' => $relative]);
        $messaging = Mockery::mock(Messaging::class);
        $messaging->shouldReceive('send')->once()->andReturn(['name' => 'projects/demo/messages/2']);
        $this->app->instance(Messaging::class, $messaging);
        $cwd = getcwd();
        chdir(public_path());

        try {
            $this->assertSame('projects/demo/messages/2', app(LiveGateway::class)->sendPush('fcm-token', 'T', 'B'));
        } finally {
            chdir($cwd);
            unlink(base_path($relative));
        }
    }

    public function test_resolver_picks_driver_from_clinic_mode(): void
    {
        $resolver = app(GatewayResolver::class);

        $this->assertInstanceOf(LogGateway::class, $resolver->for(Clinic::factory()->make(['notification_mode' => NotificationMode::LOG])));
        $this->assertInstanceOf(LiveGateway::class, $resolver->for(Clinic::factory()->make(['notification_mode' => NotificationMode::LIVE])));
    }
}
