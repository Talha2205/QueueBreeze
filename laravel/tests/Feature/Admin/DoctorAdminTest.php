<?php

namespace Tests\Feature\Admin;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DoctorAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Dr. Ayesha Khan',
            'specialty' => 'General Physician',
            'token_prefix' => 'a',
            'avg_consultation_minutes' => 12,
            'is_available_today' => true,
            'is_active' => true,
        ];
    }

    public function test_list_shows_only_this_clinics_doctors(): void
    {
        Doctor::factory()->for($this->admin->clinic)->create();
        Doctor::factory()->create();

        $this->actingAs($this->admin)->get('/admin/doctors')->assertInertia(fn (Assert $page) => $page
            ->component('admin/doctors/index')
            ->has('doctors', 1));
    }

    public function test_create_doctor(): void
    {
        $this->actingAs($this->admin)->get('/admin/doctors/create')->assertInertia(fn (Assert $page) => $page->component('admin/doctors/form')->where('doctor', null));

        $this->actingAs($this->admin)->post('/admin/doctors', $this->payload())->assertRedirect('/admin/doctors')->assertSessionHas('success', 'Dr. Ayesha Khan saved.');

        $doctor = Doctor::sole();
        $this->assertSame($this->admin->clinic_id, $doctor->clinic_id);
        $this->assertSame('A', $doctor->token_prefix);
        $this->assertSame(12, $doctor->avg_consultation_minutes);
    }

    public function test_prefix_must_be_a_single_letter_unique_in_the_clinic(): void
    {
        Doctor::factory()->for($this->admin->clinic)->create(['name' => 'Dr. Existing', 'token_prefix' => 'A']);

        $this->actingAs($this->admin)->post('/admin/doctors', $this->payload(['token_prefix' => 'AB']))->assertSessionHasErrors('token_prefix');
        $this->actingAs($this->admin)->post('/admin/doctors', $this->payload())->assertSessionHasErrors(['token_prefix' => 'Prefix A is already used by Dr. Existing.']);
    }

    public function test_same_prefix_is_fine_in_another_clinic(): void
    {
        Doctor::factory()->create(['token_prefix' => 'A']);

        $this->actingAs($this->admin)->post('/admin/doctors', $this->payload())->assertSessionHasNoErrors();
    }

    public function test_consultation_minutes_range(): void
    {
        $this->actingAs($this->admin)->post('/admin/doctors', $this->payload(['avg_consultation_minutes' => 0]))->assertSessionHasErrors('avg_consultation_minutes');
        $this->actingAs($this->admin)->post('/admin/doctors', $this->payload(['avg_consultation_minutes' => 241]))->assertSessionHasErrors('avg_consultation_minutes');
    }

    public function test_edit_doctor_keeping_own_prefix(): void
    {
        $doctor = Doctor::factory()->for($this->admin->clinic)->create(['token_prefix' => 'A']);

        $this->actingAs($this->admin)->get("/admin/doctors/{$doctor->id}/edit")->assertInertia(fn (Assert $page) => $page->where('doctor.id', $doctor->id));
        $this->actingAs($this->admin)->put("/admin/doctors/{$doctor->id}", $this->payload(['name' => 'Dr. Renamed', 'is_active' => false]))->assertRedirect('/admin/doctors');

        $this->assertSame('Dr. Renamed', $doctor->fresh()->name);
        $this->assertFalse($doctor->fresh()->is_active);
    }

    public function test_cannot_edit_another_clinics_doctor(): void
    {
        $doctor = Doctor::factory()->create();

        $this->actingAs($this->admin)->get("/admin/doctors/{$doctor->id}/edit")->assertForbidden();
        $this->actingAs($this->admin)->put("/admin/doctors/{$doctor->id}", $this->payload())->assertForbidden();
    }
}
