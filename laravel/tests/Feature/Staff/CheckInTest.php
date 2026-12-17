<?php

namespace Tests\Feature\Staff;

use App\Enums\NotificationChannel;
use App\Models\Doctor;
use App\Models\QueueEntry;
use App\Models\User;
use App\Services\QrSigner;
use App\Services\Queue\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private QueueEntry $entry;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $doctor = Doctor::factory()->for($this->user->clinic)->create(['token_prefix' => 'A']);
        $this->entry = app(QueueService::class)->joinOnline($doctor, 'Usman Tariq', '+923000000001', NotificationChannel::SMS);
    }

    public function test_check_in_page_renders_empty(): void
    {
        $this->actingAs($this->user)->get('/check-in')->assertInertia(fn (Assert $page) => $page
            ->component('staff/check-in')
            ->where('result', null));
    }

    public function test_check_in_by_token_number(): void
    {
        $this->actingAs($this->user)->postJson('/check-in', ['token' => ' a001 '])
            ->assertOk()
            ->assertJson(['id' => $this->entry->id, 'token_number' => 'A001', 'patient_name' => 'Usman Tariq', 'already_checked_in' => false]);

        $this->assertTrue($this->entry->fresh()->checked_in);
    }

    public function test_opening_the_page_with_a_token_does_not_check_in(): void
    {
        $this->actingAs($this->user)->get('/check-in?token=a001')->assertInertia(fn (Assert $page) => $page
            ->where('token', 'A001')
            ->where('result', null));

        $this->assertFalse($this->entry->fresh()->checked_in);
    }

    public function test_second_check_in_is_reported(): void
    {
        $this->actingAs($this->user)->postJson('/check-in', ['token' => 'A001']);

        $this->actingAs($this->user)->postJson('/check-in', ['token' => 'A001'])->assertOk()->assertJson(['already_checked_in' => true]);
    }

    public function test_unknown_token_number(): void
    {
        $this->actingAs($this->user)->postJson('/check-in', ['token' => 'Z999'])
            ->assertUnprocessable()
            ->assertJson(['message' => 'No token Z999 was issued today.']);
    }

    public function test_token_of_another_clinic_is_not_found(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/check-in', ['token' => 'A001'])->assertUnprocessable();

        $this->assertFalse($this->entry->fresh()->checked_in);
    }

    public function test_finished_token_cannot_be_checked_in(): void
    {
        app(QueueService::class)->cancel($this->entry, $this->user);

        $this->actingAs($this->user)->postJson('/check-in', ['token' => 'A001'])
            ->assertUnprocessable()
            ->assertJson(['message' => 'Token A001 is Cancelled, so it cannot be checked in.']);

        $this->assertFalse($this->entry->fresh()->checked_in);
    }

    public function test_page_lists_todays_open_patients_of_the_clinic_with_their_place_in_line(): void
    {
        $queue = app(QueueService::class);
        $second = $queue->joinOnline($this->entry->doctor, 'Hina Javed', '+923000000002', NotificationChannel::SMS);
        $cancelled = $queue->joinOnline($this->entry->doctor, 'Gone Home', '+923000000003', NotificationChannel::SMS);
        $queue->cancel($cancelled, $this->user);
        $queue->joinOnline(Doctor::factory()->create(), 'Other Clinic', '+923000000004', NotificationChannel::SMS);

        $this->actingAs($this->user)->get('/check-in')->assertInertia(fn (Assert $page) => $page
            ->has('patients', 2)
            ->where('patients.0.id', $this->entry->id)
            ->where('patients.0.position', 1)
            ->where('patients.0.phone', '+92 3XX XXXX001')
            ->where('patients.1.id', $second->id)
            ->where('patients.1.position', 2)
            ->where('patients.1.checked_in_at', null));
    }

    public function test_page_leaves_whatsapp_messages_to_the_dashboard_and_doctor_queue(): void
    {
        app(QueueService::class)->joinOnline($this->entry->doctor, 'Hina Javed', '+923000000002', NotificationChannel::WHATSAPP);

        $this->actingAs($this->user)->get('/check-in')->assertInertia(fn (Assert $page) => $page->missing('whatsappQueue'));
        $this->actingAs($this->user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->has('whatsappQueue.0'));
    }

    public function test_valid_qr_scan_checks_in(): void
    {
        $url = app(QrSigner::class)->checkInUrl($this->entry);

        $this->actingAs($this->user)->followingRedirects()->get($url)->assertInertia(fn (Assert $page) => $page
            ->component('staff/check-in')
            ->where('result.token_number', 'A001'));

        $this->assertTrue($this->entry->fresh()->checked_in);
    }

    public function test_qr_scan_of_a_finished_token_shows_an_error(): void
    {
        app(QueueService::class)->cancel($this->entry, $this->user);

        $this->actingAs($this->user)->get(app(QrSigner::class)->checkInUrl($this->entry))
            ->assertRedirect('/check-in')
            ->assertSessionHas('error', 'Token A001 is Cancelled, so it cannot be checked in.');
    }

    public function test_tampered_qr_is_rejected(): void
    {
        $this->actingAs($this->user)->get("/check-in/scan?token={$this->entry->public_id}&sig=forged")
            ->assertRedirect('/check-in')
            ->assertSessionHas('error', 'That QR code is not valid for this clinic.');

        $this->assertFalse($this->entry->fresh()->checked_in);
    }

    public function test_qr_from_another_clinic_is_rejected(): void
    {
        $url = app(QrSigner::class)->checkInUrl($this->entry);

        $this->actingAs(User::factory()->create())->get($url)->assertSessionHas('error', 'That QR code is not valid for this clinic.');
    }
}
