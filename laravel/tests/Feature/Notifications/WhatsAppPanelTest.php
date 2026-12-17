<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WhatsAppPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->user->clinic->update(['name' => 'City Care']);
    }

    private function entry(?Clinic $clinic = null, array $attributes = []): QueueEntry
    {
        $clinic ??= $this->user->clinic;
        $doctor = $clinic->doctors()->first() ?? Doctor::factory()->for($clinic)->create(['name' => 'Dr. Ayesha', 'token_prefix' => 'A']);

        return QueueEntry::factory()
            ->for($doctor)
            ->create($attributes + ['patient_phone' => '+923001234567', 'notification_channel' => NotificationChannel::WHATSAPP]);
    }

    private function pending(NotificationType $type, ?QueueEntry $entry = null, array $attributes = []): NotificationLog
    {
        $entry ??= $this->entry();

        return NotificationLog::create($attributes + [
            'clinic_id' => $entry->clinic_id,
            'queue_entry_id' => $entry->id,
            'channel' => NotificationChannel::WHATSAPP,
            'type' => $type,
            'recipient' => $entry->patient_phone,
            'body' => "Token {$entry->token_number}: hello",
            'status' => NotificationStatus::PENDING_MANUAL,
        ]);
    }

    public function test_mark_sent_records_who_sent_it(): void
    {
        $log = $this->pending(NotificationType::JOINED);

        $this->actingAs($this->user)->post("/notifications/{$log->id}/mark-sent")->assertRedirect();

        $log->refresh();
        $this->assertSame(NotificationStatus::SENT_MANUAL, $log->status);
        $this->assertSame($this->user->id, $log->user_id);
        $this->assertNotNull($log->sent_at);
    }

    public function test_dismiss(): void
    {
        $log = $this->pending(NotificationType::JOINED);

        $this->actingAs($this->user)->post("/notifications/{$log->id}/dismiss")->assertRedirect();

        $this->assertSame(NotificationStatus::DISMISSED, $log->fresh()->status);
    }

    public function test_another_clinics_message_cannot_be_marked_or_dismissed(): void
    {
        $foreign = $this->pending(NotificationType::JOINED, $this->entry(Clinic::factory()->create()));

        $this->actingAs($this->user)->post("/notifications/{$foreign->id}/mark-sent")->assertForbidden();
        $this->actingAs($this->user)->post("/notifications/{$foreign->id}/dismiss")->assertForbidden();

        $this->assertSame(NotificationStatus::PENDING_MANUAL, $foreign->fresh()->status);
    }

    public function test_only_pending_messages_can_be_marked(): void
    {
        $dismissed = $this->pending(NotificationType::JOINED, null, ['status' => NotificationStatus::DISMISSED]);

        $this->actingAs($this->user)->post("/notifications/{$dismissed->id}/mark-sent")->assertSessionHas('error');

        $this->assertSame(NotificationStatus::DISMISSED, $dismissed->fresh()->status);
    }

    public function test_guests_cannot_mark_sent(): void
    {
        $log = $this->pending(NotificationType::JOINED);

        $this->post("/notifications/{$log->id}/mark-sent")->assertRedirect('/login');
    }

    public function test_dashboard_lists_pending_whatsapp_urgent_first_with_masked_phones(): void
    {
        $joined = $this->pending(NotificationType::JOINED);
        $called = $this->pending(NotificationType::CALLED);
        $approaching = $this->pending(NotificationType::APPROACHING);
        $this->pending(NotificationType::JOINED, null, ['status' => NotificationStatus::SENT_MANUAL]);
        $this->pending(NotificationType::JOINED, $this->entry(Clinic::factory()->create()));

        $this->actingAs($this->user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('whatsappQueue', fn ($rows) => collect($rows)->pluck('id')->all() === [$approaching->id, $called->id, $joined->id])
            ->where('whatsappQueue.0.type', 'APPROACHING')
            ->where('whatsappQueue.0.type_label', 'Turn approaching')
            ->where('whatsappQueue.0.recipient', '+92 3XX XXXX567')
            ->where('whatsappQueue.0.url', 'https://web.whatsapp.com/send?phone=923001234567&text='.rawurlencode($approaching->body))
            ->where('whatsappQueue.0.token_number', $approaching->queueEntry->token_number));
    }

    public function test_desktop_setting_switches_links_to_the_app(): void
    {
        $this->user->clinic->update(['whatsapp_desktop' => true]);
        $log = $this->pending(NotificationType::JOINED);

        $this->actingAs($this->user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('whatsappQueue.0.url', 'whatsapp://send?phone=923001234567&text='.rawurlencode($log->body)));
    }

    public function test_entry_links_offer_every_active_whatsapp_template(): void
    {
        $this->user->clinic->messageTemplates()->where('type', NotificationType::SKIPPED)->where('channel', NotificationChannel::WHATSAPP)->update(['is_active' => false]);
        $entry = $this->entry();

        $response = $this->actingAs($this->user)->getJson("/entries/{$entry->id}/whatsapp")->assertOk();

        $this->assertSame(['JOINED', 'APPROACHING', 'CALLED', 'RECALLED', 'CANCELLED'], array_column($response->json('messages'), 'type'));
        $called = collect($response->json('messages'))->firstWhere('type', 'CALLED');
        $this->assertSame('Called in', $called['label']);
        $this->assertSame('https://web.whatsapp.com/send?phone=923001234567&text='.rawurlencode("City Care: Token A001, please proceed to Dr. Ayesha's room now."), $called['url']);
    }

    public function test_compose_form_gets_each_message_filled_in_for_the_patient(): void
    {
        $entry = $this->entry();

        $whatsApp = $this->actingAs($this->user)->getJson("/entries/{$entry->id}/messages?channel=WHATSAPP")->assertOk()->json('messages');
        $sms = $this->actingAs($this->user)->getJson("/entries/{$entry->id}/messages?channel=SMS")->assertOk()->json('messages');

        $this->assertSame(['JOINED', 'APPROACHING', 'CALLED', 'SKIPPED', 'RECALLED', 'CANCELLED'], array_column($whatsApp, 'type'));
        $this->assertSame('Joined', $whatsApp[0]['label']);
        $this->assertStringContainsString('Your QR code and live position: '.route('patient.token', $entry->public_id), $whatsApp[0]['body']);
        $this->assertStringContainsString('City Care: Your token is A001 for Dr. Ayesha.', $sms[0]['body']);
    }

    public function test_compose_messages_are_clinic_scoped_and_validate_the_channel(): void
    {
        $this->actingAs($this->user)->getJson('/entries/'.$this->entry(Clinic::factory()->create())->id.'/messages?channel=SMS')->assertForbidden();
        $this->actingAs($this->user)->getJson('/entries/'.$this->entry()->id.'/messages?channel=FAX')->assertUnprocessable();
    }

    public function test_entry_links_are_clinic_scoped_and_need_a_phone(): void
    {
        $this->actingAs($this->user)->getJson('/entries/'.$this->entry(Clinic::factory()->create())->id.'/whatsapp')->assertForbidden();
        $this->actingAs($this->user)->getJson('/entries/'.$this->entry(null, ['patient_phone' => null])->id.'/whatsapp')->assertUnprocessable();
    }

    public function test_sending_a_template_from_the_queue_is_logged_as_sent_by_staff(): void
    {
        $entry = $this->entry();

        $this->actingAs($this->user)->postJson("/entries/{$entry->id}/whatsapp", ['type' => 'CALLED'])->assertNoContent();

        $log = NotificationLog::sole();
        $this->assertSame(NotificationStatus::SENT_MANUAL, $log->status);
        $this->assertSame(NotificationType::CALLED, $log->type);
        $this->assertSame(NotificationChannel::WHATSAPP, $log->channel);
        $this->assertSame($this->user->id, $log->user_id);
        $this->assertSame("City Care: Token A001, please proceed to Dr. Ayesha's room now.", $log->body);
    }

    public function test_sending_from_the_queue_closes_the_matching_pending_message(): void
    {
        $entry = $this->entry();
        $pending = $this->pending(NotificationType::CALLED, $entry);
        $other = $this->pending(NotificationType::JOINED, $entry);

        $this->actingAs($this->user)->postJson("/entries/{$entry->id}/whatsapp", ['type' => 'CALLED'])->assertNoContent();

        $this->assertSame(2, NotificationLog::count());
        $this->assertSame(NotificationStatus::SENT_MANUAL, $pending->fresh()->status);
        $this->assertSame($this->user->id, $pending->fresh()->user_id);
        $this->assertSame(NotificationStatus::PENDING_MANUAL, $other->fresh()->status);
    }

    public function test_dashboard_only_lists_todays_pending_messages(): void
    {
        $old = $this->pending(NotificationType::JOINED, $this->entry(null, ['queue_date' => today()->subDay()]));

        $this->actingAs($this->user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->has('whatsappQueue', 0));
        $this->assertSame(NotificationStatus::PENDING_MANUAL, $old->fresh()->status);
    }

    public function test_sending_a_template_validates_the_type_and_clinic(): void
    {
        $entry = $this->entry();

        $this->actingAs($this->user)->postJson("/entries/{$entry->id}/whatsapp", ['type' => 'MANUAL'])->assertUnprocessable();
        $this->actingAs($this->user)->postJson('/entries/'.$this->entry(Clinic::factory()->create())->id.'/whatsapp', ['type' => 'CALLED'])->assertForbidden();
        $this->assertSame(0, NotificationLog::count());
    }

    public function test_doctor_queue_masks_phones(): void
    {
        $entry = $this->entry();

        $this->actingAs($this->user)->get("/doctors/{$entry->doctor_id}/queue")->assertInertia(fn (Assert $page) => $page
            ->where('rows.0.phone', '+92 3XX XXXX567')
            ->where('rows.0.has_phone', true));
    }

    public function test_dashboard_shows_sms_gateway_health_cached_for_a_minute(): void
    {
        config(['services.android_sms.driver' => 'android', 'services.android_sms.url' => 'http://192.168.1.50:8080']);
        Cache::flush();
        Http::fake(['192.168.1.50:8080/health' => Http::response(['status' => 'pass'])]);

        $this->actingAs($this->user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('smsGateway', 'online'));
        Http::fake(['*' => Http::failedConnection()]);
        $this->actingAs($this->user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('smsGateway', 'online'));

        $this->travel(61)->seconds();
        $this->actingAs($this->user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('smsGateway', 'offline'));
    }

    public function test_dashboard_reports_log_driver(): void
    {
        $this->actingAs($this->user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('smsGateway', 'log'));
    }

    public function test_doctor_queue_shows_only_that_doctors_messages(): void
    {
        $mine = $this->pending(NotificationType::CALLED);
        $otherDoctor = Doctor::factory()->for($this->user->clinic)->create(['token_prefix' => 'B']);
        $this->pending(NotificationType::CALLED, QueueEntry::factory()->for($otherDoctor)->create([
            'patient_phone' => '+923001234568', 'notification_channel' => NotificationChannel::WHATSAPP,
        ]));

        $this->actingAs($this->user)->get("/doctors/{$mine->queueEntry->doctor_id}/queue")->assertInertia(fn (Assert $page) => $page
            ->has('whatsappQueue', 1)
            ->where('whatsappQueue.0.id', $mine->id));
    }
}
