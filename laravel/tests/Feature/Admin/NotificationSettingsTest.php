<?php

namespace Tests\Feature\Admin;

use App\Enums\NotificationChannel;
use App\Enums\NotificationMode;
use App\Enums\NotificationType;
use App\Models\Clinic;
use App\Models\MessageTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.android_sms.driver' => 'android',
            'services.android_sms.url' => 'http://192.168.1.50:8080',
            'services.android_sms.username' => 'sms',
            'services.android_sms.password' => 'very-secret',
        ]);
        $this->admin = User::factory()->admin()->create();
        $this->admin->clinic->update(['name' => 'City Care']);
    }

    private function template(NotificationType $type, NotificationChannel $channel = NotificationChannel::SMS, ?Clinic $clinic = null): MessageTemplate
    {
        return ($clinic ?? $this->admin->clinic)->messageTemplates()->where('type', $type)->where('channel', $channel)->sole();
    }

    public function test_page_lists_templates_samples_and_gateway_without_the_password(): void
    {
        Http::fake(['*' => Http::response(['status' => 'pass'])]);

        $response = $this->actingAs($this->admin)->get('/admin/notifications');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('admin/notifications')
            ->has('templates', 12)
            ->where('templates.0.type', 'JOINED')
            ->where('templates.0.type_label', 'Joined')
            ->where('templates.0.default_body', MessageTemplate::DEFAULTS['JOINED'])
            ->where('placeholders', MessageTemplate::PLACEHOLDERS)
            ->where('sample.{clinic}', 'City Care')
            ->where('clinic.notify_threshold', 3)
            ->where('clinic.whatsapp_desktop', false)
            ->where('gateway.driver', 'android')
            ->where('gateway.url', 'http://192.168.1.50:8080')
            ->where('gateway.username', 'sms')
            ->where('gateway.password_set', true)
            ->where('gateway.status', 'online'));
        $this->assertStringNotContainsString('very-secret', $response->getContent());
    }

    public function test_receptionists_cannot_open_or_change_it(): void
    {
        $receptionist = User::factory()->for($this->admin->clinic)->create();
        $template = $this->template(NotificationType::JOINED);

        $this->actingAs($receptionist)->get('/admin/notifications')->assertForbidden();
        $this->actingAs($receptionist)->put("/admin/notifications/templates/{$template->id}", ['body' => 'x', 'is_active' => true])->assertForbidden();
        $this->actingAs($receptionist)->post('/admin/notifications/test-sms', ['phone' => '03001234567'])->assertForbidden();
    }

    public function test_admin_edits_a_template(): void
    {
        $template = $this->template(NotificationType::CALLED, NotificationChannel::WHATSAPP);

        $this->actingAs($this->admin)->put("/admin/notifications/templates/{$template->id}", ['body' => '*{token}* — آپ کی باری', 'is_active' => false])
            ->assertRedirect()->assertSessionHas('success');

        $template->refresh();
        $this->assertSame('*{token}* — آپ کی باری', $template->body);
        $this->assertFalse($template->is_active);
    }

    public function test_template_body_is_required(): void
    {
        $template = $this->template(NotificationType::CALLED);

        $this->actingAs($this->admin)->put("/admin/notifications/templates/{$template->id}", ['body' => '  ', 'is_active' => true])->assertSessionHasErrors('body');
    }

    public function test_reset_restores_the_default_wording(): void
    {
        $template = $this->template(NotificationType::SKIPPED);
        $template->update(['body' => 'Custom', 'is_active' => false]);

        $this->actingAs($this->admin)->post("/admin/notifications/templates/{$template->id}/reset")->assertRedirect();

        $template->refresh();
        $this->assertSame(MessageTemplate::DEFAULTS['SKIPPED'], $template->body);
        $this->assertTrue($template->is_active);
    }

    public function test_another_clinics_template_is_off_limits(): void
    {
        $foreign = $this->template(NotificationType::JOINED, NotificationChannel::SMS, Clinic::factory()->create());

        $this->actingAs($this->admin)->put("/admin/notifications/templates/{$foreign->id}", ['body' => 'Hacked', 'is_active' => true])->assertForbidden();
        $this->actingAs($this->admin)->post("/admin/notifications/templates/{$foreign->id}/reset")->assertForbidden();
        $this->assertSame(MessageTemplate::DEFAULTS['JOINED'], $foreign->fresh()->body);
    }

    public function test_admin_updates_notification_settings(): void
    {
        $this->actingAs($this->admin)->put('/admin/notifications', ['notify_threshold' => 5, 'whatsapp_desktop' => true, 'notification_mode' => 'live'])
            ->assertRedirect('/admin/notifications')->assertSessionHas('success');

        $clinic = $this->admin->clinic->fresh();
        $this->assertSame(5, $clinic->notify_threshold);
        $this->assertTrue($clinic->whatsapp_desktop);
        $this->assertSame(NotificationMode::LIVE, $clinic->notification_mode);
    }

    public function test_notification_settings_are_validated(): void
    {
        $this->actingAs($this->admin)->put('/admin/notifications', ['notify_threshold' => 0, 'whatsapp_desktop' => 'maybe', 'notification_mode' => 'pigeon'])
            ->assertSessionHasErrors(['notify_threshold', 'whatsapp_desktop', 'notification_mode']);
    }

    public function test_send_test_sms_success(): void
    {
        Http::fake(['192.168.1.50:8080/message' => Http::response(['id' => 'gw-1'], 202)]);

        $this->actingAs($this->admin)->post('/admin/notifications/test-sms', ['phone' => '0300-1234567'])
            ->assertSessionHas('success', 'Test SMS sent to +92 3XX XXXX567 (gateway id gw-1).');

        Http::assertSent(fn (Request $request) => $request['phoneNumbers'] === ['+923001234567']);
    }

    public function test_send_test_sms_reports_an_unreachable_gateway(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->actingAs($this->admin)->post('/admin/notifications/test-sms', ['phone' => '03001234567'])
            ->assertSessionHas('error', 'Test SMS failed: Gateway phone unreachable at 192.168.1.50');
    }

    public function test_send_test_sms_needs_a_valid_number(): void
    {
        Http::fake();

        $this->actingAs($this->admin)->post('/admin/notifications/test-sms', ['phone' => '12'])->assertSessionHasErrors('phone');

        Http::assertNothingSent();
    }
}
