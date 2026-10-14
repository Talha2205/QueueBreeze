<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsTestCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.android_sms.driver' => 'android', 'services.android_sms.url' => 'http://192.168.1.50:8080']);
    }

    public function test_sends_a_test_message(): void
    {
        Http::fake(['*' => Http::response(['id' => 'gw-9'], 202)]);

        $this->artisan('sms:test', ['phone' => '0300 1234567'])
            ->expectsOutput('Test SMS sent to +923001234567 (gateway id gw-9).')
            ->assertSuccessful();
    }

    public function test_reports_an_unreachable_gateway(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->artisan('sms:test', ['phone' => '03001234567'])
            ->expectsOutput('Test SMS failed: Gateway phone unreachable at 192.168.1.50')
            ->assertFailed();
    }

    public function test_rejects_an_invalid_number(): void
    {
        Http::fake();

        $this->artisan('sms:test', ['phone' => '123'])->assertFailed();

        Http::assertNothingSent();
    }
}
