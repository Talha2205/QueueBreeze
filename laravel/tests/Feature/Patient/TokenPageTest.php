<?php

namespace Tests\Feature\Patient;

use App\Enums\NotificationChannel;
use App\Enums\QueueStatus;
use App\Models\Doctor;
use App\Models\QueueEntry;
use App\Services\Queue\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TokenPageTest extends TestCase
{
    use RefreshDatabase;

    private QueueEntry $entry;

    protected function setUp(): void
    {
        parent::setUp();

        $doctor = Doctor::factory()->create(['name' => 'Dr. Ayesha Khan', 'token_prefix' => 'A']);
        $queue = app(QueueService::class);
        $queue->joinOnline($doctor, 'First', '+923000000001', NotificationChannel::SMS);
        $this->entry = $queue->joinOnline($doctor, 'Usman Tariq', '+923001234567', NotificationChannel::WHATSAPP);
    }

    public function test_token_page_shows_live_position_and_masked_phone(): void
    {
        $this->get("/q/{$this->entry->public_id}")->assertInertia(fn (Assert $page) => $page
            ->component('patient/token')
            ->where('entry.token_number', 'A002')
            ->where('entry.doctor_name', 'Dr. Ayesha Khan')
            ->where('entry.status', 'WAITING')
            ->where('entry.phone_masked', '+92 3XX XXX X567')
            ->where('entry.channel', 'WHATSAPP')
            ->where('entry.has_push', false)
            ->where('status.position', 2)
            ->where('status.ahead', 1)
            ->where('firebase', null)
            ->missing('entry.patient_phone'));
    }

    public function test_unknown_token_is_not_found(): void
    {
        $this->get('/q/'.str_repeat('a', 40))->assertNotFound();
    }

    public function test_patient_can_cancel_once(): void
    {
        $url = "/q/{$this->entry->public_id}/cancel";

        $this->post($url)->assertRedirect("/q/{$this->entry->public_id}")->assertSessionHas('success', 'Your token has been cancelled.');
        $this->assertSame(QueueStatus::CANCELLED, $this->entry->fresh()->status);

        $this->post($url)->assertSessionHas('error', 'This token can no longer be cancelled.');
    }

    public function test_push_token_is_stored(): void
    {
        $this->postJson("/q/{$this->entry->public_id}/push-token", ['token' => 'fcm-device-token'])->assertNoContent();

        $this->assertSame('fcm-device-token', $this->entry->fresh()->fcm_token);
    }

    public function test_push_token_is_required(): void
    {
        $this->postJson("/q/{$this->entry->public_id}/push-token", ['token' => ''])->assertUnprocessable();
    }

    public function test_check_in_qr_is_a_png(): void
    {
        $response = $this->get("/q/{$this->entry->public_id}/qr.png");

        $response->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", $response->getContent());
    }

    public function test_firebase_web_config_is_shared_when_configured(): void
    {
        config([
            'services.firebase_web.apiKey' => 'key',
            'services.firebase_web.projectId' => 'demo',
            'services.firebase_web.messagingSenderId' => '123',
            'services.firebase_web.appId' => '1:123:web:abc',
            'services.firebase_web.vapidKey' => 'vapid',
        ]);

        $this->get("/q/{$this->entry->public_id}")->assertInertia(fn (Assert $page) => $page
            ->where('firebase.projectId', 'demo')
            ->where('firebase.vapidKey', 'vapid'));
    }

    public function test_service_worker_is_served_with_config(): void
    {
        config(['services.firebase_web.projectId' => 'demo-project']);

        $this->get('/firebase-messaging-sw.js')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/javascript; charset=UTF-8')
            ->assertSee('demo-project', false);
    }

    public function test_service_worker_lets_the_sdk_show_notifications_once(): void
    {
        $script = $this->get('/firebase-messaging-sw.js')->getContent();

        $this->assertStringNotContainsString('onBackgroundMessage', $script);
        preg_match_all("~icon: '([^']+)'~", $script, $icons);
        foreach ($icons[1] as $icon) {
            $this->assertFileExists(public_path($icon));
        }
    }
}
