<?php

namespace Tests\Feature\Patient;

use App\Enums\NotificationChannel;
use App\Enums\QueueSource;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\QueueEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class JoinFlowTest extends TestCase
{
    use RefreshDatabase;

    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $clinic = Clinic::factory()->create(['name' => 'City Care Clinic', 'slug' => 'city-care']);
        $this->doctor = Doctor::factory()->for($clinic)->create(['name' => 'Dr. Ayesha Khan', 'token_prefix' => 'A']);
    }

    private function submit(array $overrides = []): TestResponse
    {
        return $this->post('/join', $overrides + [
            'doctor_id' => $this->doctor->id,
            'name' => 'Usman Tariq',
            'phone' => '0300 1234567',
            'channel' => 'WHATSAPP',
            'website' => '',
        ]);
    }

    public function test_home_page_renders(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->component('patient/home'));
    }

    public function test_join_lists_the_clinics_doctors_with_live_summary(): void
    {
        Doctor::factory()->for($this->doctor->clinic)->unavailable()->create(['name' => 'Dr. Sana Malik']);
        Doctor::factory()->for($this->doctor->clinic)->create(['name' => 'Dr. Retired', 'is_active' => false]);

        $this->get('/join')->assertInertia(fn (Assert $page) => $page
            ->component('patient/join')
            ->where('clinic.name', 'City Care Clinic')
            ->has('doctors', 2)
            ->where('doctors.0.name', 'Dr. Ayesha Khan')
            ->where('doctors.0.accepting', true)
            ->where('doctors.1.accepting', false));
    }

    public function test_clinic_query_picks_another_clinic(): void
    {
        Clinic::factory()->create(['name' => 'Second Clinic', 'slug' => 'second']);

        $this->get('/join?clinic=second')->assertInertia(fn (Assert $page) => $page
            ->where('clinic.name', 'Second Clinic')
            ->has('clinics', 2));
    }

    public function test_details_page_for_a_paused_doctor_redirects_back(): void
    {
        $this->doctor->update(['is_available_today' => false]);

        $this->get("/join/details?doctor={$this->doctor->id}")->assertRedirect('/join')->assertSessionHas('error');
    }

    public function test_details_page_renders_for_an_open_doctor(): void
    {
        $this->get("/join/details?doctor={$this->doctor->id}")->assertInertia(fn (Assert $page) => $page
            ->component('patient/join-details')
            ->where('doctor.name', 'Dr. Ayesha Khan'));
    }

    public function test_joining_creates_a_token_and_opens_the_token_page(): void
    {
        $response = $this->submit();

        $entry = QueueEntry::sole();
        $response->assertRedirect("/q/{$entry->public_id}");
        $this->assertSame('A001', $entry->token_number);
        $this->assertSame('+923001234567', $entry->patient_phone);
        $this->assertSame(NotificationChannel::WHATSAPP, $entry->notification_channel);
        $this->assertSame(QueueSource::ONLINE, $entry->source);
    }

    public function test_invalid_phone_is_rejected(): void
    {
        $this->submit(['phone' => '042 3500000'])->assertSessionHasErrors('phone');

        $this->assertSame(0, QueueEntry::count());
    }

    public function test_numbers_from_other_countries_are_accepted(): void
    {
        $this->submit(['phone' => '+44 7400 123456'])->assertRedirect();

        $this->assertSame('+447400123456', QueueEntry::firstOrFail()->patient_phone);
    }

    public function test_local_numbers_use_the_clinic_country(): void
    {
        $this->doctor->clinic->update(['country' => 'GB']);

        $this->submit(['phone' => '07400 123456'])->assertRedirect();

        $this->assertSame('+447400123456', QueueEntry::firstOrFail()->patient_phone);
    }

    public function test_push_is_not_a_join_channel(): void
    {
        $this->submit(['channel' => 'PUSH'])->assertSessionHasErrors('channel');
    }

    public function test_honeypot_blocks_bots(): void
    {
        $this->submit(['website' => 'http://spam.example'])->assertSessionHasErrors('website');

        $this->assertSame(0, QueueEntry::count());
    }

    public function test_paused_doctor_cannot_be_joined(): void
    {
        $this->doctor->update(['is_available_today' => false]);

        $this->submit()->assertRedirect('/join')->assertSessionHas('error', 'This doctor is not accepting online tokens right now.');
    }

    public function test_duplicate_phone_redirects_to_existing_token(): void
    {
        $this->submit();
        $existing = QueueEntry::sole();

        $this->submit(['name' => 'Usman again'])
            ->assertRedirect("/q/{$existing->public_id}")
            ->assertSessionHas('success', 'You already have token A001 with this doctor today. Here it is.');

        $this->assertSame(1, QueueEntry::count());
    }

    public function test_joining_is_rate_limited_per_ip(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->submit(['phone' => sprintf('030000000%02d', $i)]);
        }

        $this->submit(['phone' => '03000000099'])->assertStatus(429);
    }
}
