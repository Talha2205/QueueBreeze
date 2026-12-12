<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\QueueStatus;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationPageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    private function log(Clinic $clinic, array $attributes = []): NotificationLog
    {
        return NotificationLog::create($attributes + [
            'clinic_id' => $clinic->id,
            'channel' => NotificationChannel::SMS,
            'type' => NotificationType::MANUAL,
            'recipient' => '+923001234567',
            'body' => 'Hello',
            'status' => NotificationStatus::SENT,
        ]);
    }

    private function entry(array $attributes = []): QueueEntry
    {
        return QueueEntry::factory()->for(Doctor::factory()->for($this->user->clinic))->create($attributes);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/notifications')->assertRedirect('/login');
    }

    public function test_index_shows_only_this_clinics_logs_with_masked_phones(): void
    {
        $this->log($this->user->clinic);
        $this->log(Clinic::factory()->create());

        $this->actingAs($this->user)->get('/notifications')->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index')
            ->has('logs.data', 1)
            ->where('logs.data.0.recipient', '+92 3XX XXXX567'));
    }

    public function test_index_lists_todays_active_patients(): void
    {
        $this->entry(['patient_name' => 'Usman Tariq', 'fcm_token' => 'tok']);
        $this->entry(['patient_name' => 'Done Patient', 'status' => QueueStatus::COMPLETED]);

        $this->actingAs($this->user)->get('/notifications')->assertInertia(fn (Assert $page) => $page
            ->has('patients', 1)
            ->where('patients.0.patient_name', 'Usman Tariq')
            ->where('patients.0.has_push', true));
    }

    public function test_status_filter(): void
    {
        $this->log($this->user->clinic);
        $this->log($this->user->clinic, ['status' => NotificationStatus::FAILED]);

        $this->actingAs($this->user)->get('/notifications?status=FAILED')->assertInertia(fn (Assert $page) => $page
            ->has('logs.data', 1)
            ->where('logs.data.0.status', 'FAILED')
            ->where('filters.status', 'FAILED'));
    }

    public function test_send_sms_to_a_typed_phone_number(): void
    {
        $this->actingAs($this->user)->post('/notifications', [
            'recipient_type' => 'phone',
            'phone' => '0300 1234567',
            'channel' => 'SMS',
            'body' => 'Clinic closes early today.',
        ])->assertRedirect()->assertSessionHas('success');

        $log = NotificationLog::sole();
        $this->assertSame('+923001234567', $log->recipient);
        $this->assertSame(NotificationStatus::SENT, $log->status);
        $this->assertSame($this->user->id, $log->user_id);
    }

    public function test_send_whatsapp_to_a_patient_returns_the_link_in_one_step(): void
    {
        $entry = $this->entry(['patient_phone' => '+923007654321']);

        $this->actingAs($this->user)->postJson('/notifications', [
            'recipient_type' => 'entry',
            'queue_entry_id' => $entry->id,
            'channel' => 'WHATSAPP',
            'body' => 'Doctor is running 15 minutes late.',
        ])->assertOk()->assertExactJson(['url' => 'https://web.whatsapp.com/send?phone=923007654321&text='.rawurlencode('Doctor is running 15 minutes late.')]);

        $log = NotificationLog::sole();
        $this->assertSame($entry->id, $log->queue_entry_id);
        $this->assertSame(NotificationChannel::WHATSAPP, $log->channel);
        $this->assertSame(NotificationStatus::SENT_MANUAL, $log->status);
        $this->assertSame($this->user->id, $log->user_id);
    }

    public function test_whatsapp_to_a_typed_number_uses_the_desktop_app_when_chosen(): void
    {
        $this->user->clinic->update(['whatsapp_desktop' => true]);

        $this->actingAs($this->user)->postJson('/notifications', [
            'recipient_type' => 'phone',
            'phone' => '0300 1234567',
            'channel' => 'WHATSAPP',
            'body' => 'Hi',
        ])->assertOk()->assertExactJson(['url' => 'whatsapp://send?phone=923001234567&text=Hi']);
    }

    public function test_whatsapp_validation_errors_come_back_as_json(): void
    {
        $this->actingAs($this->user)->postJson('/notifications', [
            'recipient_type' => 'phone',
            'phone' => '12',
            'channel' => 'WHATSAPP',
            'body' => '',
        ])->assertUnprocessable()->assertJsonValidationErrors(['phone', 'body']);

        $this->assertSame(0, NotificationLog::count());
    }

    public function test_clinic_whatsapp_setting_is_shared_with_pages(): void
    {
        $this->user->clinic->update(['whatsapp_desktop' => true]);

        $this->actingAs($this->user)->get('/notifications')->assertInertia(fn (Assert $page) => $page->where('auth.clinic.whatsapp_desktop', true));
    }

    public function test_failed_whatsapp_cannot_be_retried(): void
    {
        $failed = $this->log($this->user->clinic, ['status' => NotificationStatus::FAILED, 'channel' => NotificationChannel::WHATSAPP]);

        $this->actingAs($this->user)->post("/notifications/{$failed->id}/resend")->assertSessionHas('error');

        $this->assertSame(NotificationStatus::FAILED, $failed->fresh()->status);
    }

    public function test_invalid_phone_is_rejected(): void
    {
        $this->actingAs($this->user)->post('/notifications', [
            'recipient_type' => 'phone',
            'phone' => '12345',
            'channel' => 'SMS',
            'body' => 'Hi',
        ])->assertSessionHasErrors('phone');

        $this->assertSame(0, NotificationLog::count());
    }

    public function test_push_requires_fcm_token(): void
    {
        $entry = $this->entry(['fcm_token' => null]);

        $this->actingAs($this->user)->post('/notifications', [
            'recipient_type' => 'entry',
            'queue_entry_id' => $entry->id,
            'channel' => 'PUSH',
            'body' => 'Hi',
        ])->assertSessionHasErrors(['channel' => 'This patient has not enabled push notifications.']);
    }

    public function test_push_cannot_target_a_bare_phone(): void
    {
        $this->actingAs($this->user)->post('/notifications', [
            'recipient_type' => 'phone',
            'phone' => '03001234567',
            'channel' => 'PUSH',
            'body' => 'Hi',
        ])->assertSessionHasErrors('channel');
    }

    public function test_cannot_message_another_clinics_patient(): void
    {
        $foreign = QueueEntry::factory()->create();

        $this->actingAs($this->user)->post('/notifications', [
            'recipient_type' => 'entry',
            'queue_entry_id' => $foreign->id,
            'channel' => 'SMS',
            'body' => 'Hi',
        ])->assertSessionHasErrors('queue_entry_id');
    }

    public function test_resend_failed_log(): void
    {
        $failed = $this->log($this->user->clinic, ['status' => NotificationStatus::FAILED]);

        $this->actingAs($this->user)->post("/notifications/{$failed->id}/resend")->assertSessionHas('success');

        $this->assertSame(1, NotificationLog::count());
        $this->assertSame(NotificationStatus::SENT, $failed->fresh()->status);
        $this->assertSame(1, $failed->fresh()->attempts);
    }

    public function test_resend_only_applies_to_failed_logs(): void
    {
        $sent = $this->log($this->user->clinic);

        $this->actingAs($this->user)->post("/notifications/{$sent->id}/resend")->assertSessionHas('error');

        $this->assertSame(1, NotificationLog::count());
    }

    public function test_resend_of_another_clinics_log_is_forbidden(): void
    {
        $foreign = $this->log(Clinic::factory()->create(), ['status' => NotificationStatus::FAILED]);

        $this->actingAs($this->user)->post("/notifications/{$foreign->id}/resend")->assertForbidden();
    }

    public function test_manual_sends_are_rate_limited(): void
    {
        $payload = ['recipient_type' => 'phone', 'phone' => '03001234567', 'channel' => 'SMS', 'body' => 'Hi'];

        for ($i = 0; $i < 20; $i++) {
            $this->actingAs($this->user)->post('/notifications', $payload);
        }

        $this->actingAs($this->user)->post('/notifications', $payload)->assertStatus(429);
    }
}
