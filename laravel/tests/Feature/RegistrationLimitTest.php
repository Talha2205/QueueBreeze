<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\QueueEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationLimitTest extends TestCase
{
    use RefreshDatabase;

    private function signup(string $email = 'new@example.com')
    {
        return $this->post('/register', [
            'clinic_name' => 'New Clinic',
            'country' => 'GB',
            'name' => 'New Admin',
            'email' => $email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
    }

    private function join(Doctor $doctor)
    {
        return $this->post('/join', [
            'doctor_id' => $doctor->id,
            'name' => 'Usman Tariq',
            'phone' => '0300 1234567',
            'channel' => 'WHATSAPP',
            'website' => '',
        ]);
    }

    public function test_no_cap_by_default(): void
    {
        config(['limits.registrations' => 0]);
        Clinic::factory()->count(3)->create();

        $this->signup()->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
    }

    public function test_clinic_signup_is_blocked_once_clinic_limit_is_reached(): void
    {
        config(['limits.registrations' => 2]);
        Clinic::factory()->count(2)->create();

        $this->signup()->assertSessionHasErrors('clinic_name');
        $this->assertGuest();
        $this->assertDatabaseCount('clinics', 2);
        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_clinic_signup_is_blocked_once_user_limit_is_reached(): void
    {
        config(['limits.registrations' => 2]);
        $clinic = Clinic::factory()->create();
        User::factory()->count(2)->create(['clinic_id' => $clinic->id]);

        $this->signup()->assertSessionHasErrors('clinic_name');
        $this->assertGuest();
    }

    public function test_clinic_signup_works_below_the_limit(): void
    {
        config(['limits.registrations' => 2]);
        Clinic::factory()->create();

        $this->signup()->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
    }

    public function test_patients_cannot_join_once_the_entry_limit_is_reached(): void
    {
        config(['limits.registrations' => 1]);
        $doctor = Doctor::factory()->for(Clinic::factory())->create(['token_prefix' => 'A']);
        QueueEntry::factory()->for($doctor)->create();

        $this->join($doctor)->assertRedirect(route('join'))->assertSessionHas('error');
        $this->assertDatabaseCount('queue_entries', 1);
    }

    public function test_patients_can_join_below_the_limit(): void
    {
        config(['limits.registrations' => 5]);
        $doctor = Doctor::factory()->for(Clinic::factory())->create(['token_prefix' => 'A']);

        $this->join($doctor)->assertSessionMissing('error');
        $this->assertDatabaseCount('queue_entries', 1);
    }
}
