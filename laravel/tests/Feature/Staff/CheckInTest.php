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
        $this->actingAs($this->user)->get('/check-in?token=a001')->assertInertia(fn (Assert $page) => $page
            ->where('result.token_number', 'A001')
            ->where('result.already_checked_in', false));

        $this->assertTrue($this->entry->fresh()->checked_in);
    }

    public function test_second_check_in_is_reported(): void
    {
        $this->actingAs($this->user)->get('/check-in?token=A001');

        $this->actingAs($this->user)->get('/check-in?token=A001')->assertInertia(fn (Assert $page) => $page->where('result.already_checked_in', true));
    }

    public function test_unknown_token_number(): void
    {
        $this->actingAs($this->user)->get('/check-in?token=Z999')->assertInertia(fn (Assert $page) => $page
            ->where('result', null)
            ->where('error', 'No token Z999 was issued today.'));
    }

    public function test_valid_qr_scan_checks_in(): void
    {
        $url = app(QrSigner::class)->checkInUrl($this->entry);

        $this->actingAs($this->user)->get($url)->assertInertia(fn (Assert $page) => $page->where('result.token_number', 'A001'));

        $this->assertTrue($this->entry->fresh()->checked_in);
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
