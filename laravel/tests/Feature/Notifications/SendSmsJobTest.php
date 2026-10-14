<?php

namespace Tests\Feature\Notifications;

use App\Contracts\SmsSender;
use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Jobs\SendSmsJob;
use App\Models\Clinic;
use App\Models\NotificationLog;
use App\Services\Sms\AndroidGatewaySmsSender;
use App\Services\Sms\LogSmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SendSmsJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.android_sms.driver' => 'android',
            'services.android_sms.url' => 'http://192.168.1.50:8080/',
            'services.android_sms.username' => 'sms',
            'services.android_sms.password' => 's3cret-pass',
        ]);
    }

    private function log(array $attributes = []): NotificationLog
    {
        return NotificationLog::create($attributes + [
            'clinic_id' => Clinic::factory()->create()->id,
            'channel' => NotificationChannel::SMS,
            'type' => NotificationType::CALLED,
            'recipient' => '+923001234567',
            'body' => 'Token A001, please come in.',
            'status' => NotificationStatus::QUEUED,
        ]);
    }

    private function handle(NotificationLog $log): ?\Throwable
    {
        try {
            app()->call([new SendSmsJob($log->id), 'handle']);
        } catch (\Throwable $exception) {
            return $exception;
        }

        return null;
    }

    public function test_job_settings(): void
    {
        $job = new SendSmsJob(1);

        $this->assertSame(3, $job->tries);
        $this->assertSame([30, 120, 300], $job->backoff);
        $this->assertSame('notifications', $job->queue);
    }

    public function test_success_marks_the_log_sent(): void
    {
        Http::fake(['192.168.1.50:8080/message' => Http::response(['id' => 'msg-123', 'state' => 'Pending'], 202)]);
        $log = $this->log();

        $this->assertNull($this->handle($log));

        $log->refresh();
        $this->assertSame(NotificationStatus::SENT, $log->status);
        $this->assertSame(1, $log->attempts);
        $this->assertSame('msg-123', $log->provider_response);
        $this->assertNotNull($log->sent_at);
        Http::assertSent(fn (Request $request) => $request->url() === 'http://192.168.1.50:8080/message'
            && $request->method() === 'POST'
            && $request->data() === ['phoneNumbers' => ['+923001234567'], 'message' => 'Token A001, please come in.']
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('sms:s3cret-pass')));
    }

    public function test_gateway_error_marks_the_log_failed_and_throws_for_a_retry(): void
    {
        Http::fake(['*' => Http::response('boom', 500)]);
        $log = $this->log();

        $this->assertNotNull($this->handle($log));

        $log->refresh();
        $this->assertSame(NotificationStatus::FAILED, $log->status);
        $this->assertSame(1, $log->attempts);
        $this->assertSame('Gateway returned 500: boom', $log->provider_response);
    }

    public function test_retry_after_failure_counts_attempts_and_can_succeed(): void
    {
        Http::fakeSequence()->push('boom', 500)->push(['id' => 'ok-2'], 202);
        $log = $this->log();

        $this->handle($log);
        $this->handle($log);

        $log->refresh();
        $this->assertSame(NotificationStatus::SENT, $log->status);
        $this->assertSame(2, $log->attempts);
    }

    public function test_unreachable_phone_names_the_host_but_never_the_password(): void
    {
        Http::fake(['*' => Http::failedConnection('cURL error 7: Failed to connect to 192.168.1.50 port 8080')]);
        $log = $this->log();

        $this->handle($log);

        $log->refresh();
        $this->assertSame(NotificationStatus::FAILED, $log->status);
        $this->assertSame('Gateway phone unreachable at 192.168.1.50', $log->provider_response);
    }

    public function test_wrong_credentials_are_explained(): void
    {
        Http::fake(['*' => Http::response('Unauthorized', 401)]);

        $result = app(SmsSender::class)->send('+923001234567', 'Hi');

        $this->assertFalse($result->ok);
        $this->assertSame('Gateway rejected the username or password (401)', $result->response);
        $this->assertStringNotContainsString('s3cret-pass', $result->response);
    }

    public function test_already_sent_log_is_not_sent_again(): void
    {
        Http::fake();
        $log = $this->log(['status' => NotificationStatus::SENT]);

        $this->handle($log);

        Http::assertNothingSent();
        $this->assertSame(0, $log->fresh()->attempts);
    }

    public function test_driver_is_chosen_from_config(): void
    {
        $this->assertInstanceOf(AndroidGatewaySmsSender::class, app(SmsSender::class));

        config(['services.android_sms.driver' => 'log']);
        $this->assertInstanceOf(LogSmsSender::class, app(SmsSender::class));
    }

    public function test_log_driver_marks_sent_without_http(): void
    {
        config(['services.android_sms.driver' => 'log']);
        Http::fake();
        $log = $this->log();

        $this->handle($log);

        Http::assertNothingSent();
        $this->assertSame(NotificationStatus::SENT, $log->fresh()->status);
        $this->assertStringStartsWith('log-', $log->fresh()->provider_response);
    }

    public function test_health_check(): void
    {
        Http::fake(['192.168.1.50:8080/health' => Http::response(['status' => 'pass'])]);
        $this->assertTrue(app(SmsSender::class)->health());

        Http::fake(['*' => Http::failedConnection()]);
        $this->assertFalse(app(AndroidGatewaySmsSender::class)->health());
    }
}
