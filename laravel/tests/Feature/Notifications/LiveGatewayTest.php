<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationMode;
use App\Models\Clinic;
use App\Services\Notifications\GatewayResolver;
use App\Services\Notifications\LiveGateway;
use App\Services\Notifications\LogGateway;
use App\Services\Notifications\NotificationNotConfigured;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Mockery;
use Tests\TestCase;

class LiveGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['firebase.projects.app.credentials' => null]);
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
