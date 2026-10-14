<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StaffAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    public function test_list_shows_only_this_clinics_staff(): void
    {
        User::factory()->for($this->admin->clinic)->create();
        User::factory()->create();

        $this->actingAs($this->admin)->get('/admin/staff')->assertInertia(fn (Assert $page) => $page
            ->component('admin/staff/index')
            ->has('members', 2)
            ->missing('members.0.password'));
    }

    public function test_create_receptionist(): void
    {
        $this->actingAs($this->admin)->post('/admin/staff', [
            'name' => 'Front Desk',
            'email' => 'desk@example.com',
            'password' => 'long-password-1',
            'role' => 'receptionist',
            'is_active' => true,
        ])->assertRedirect('/admin/staff')->assertSessionHas('success', 'Front Desk saved.');

        $member = User::where('email', 'desk@example.com')->sole();
        $this->assertSame($this->admin->clinic_id, $member->clinic_id);
        $this->assertSame(UserRole::RECEPTIONIST, $member->role);
        $this->assertTrue(Hash::check('long-password-1', $member->password));
    }

    public function test_new_staff_need_a_long_password_and_unique_email(): void
    {
        $this->actingAs($this->admin)->post('/admin/staff', ['name' => 'X', 'email' => $this->admin->email, 'password' => 'short', 'role' => 'receptionist'])
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_edit_keeps_password_when_left_blank(): void
    {
        $member = User::factory()->for($this->admin->clinic)->create();
        $hash = $member->password;

        $this->actingAs($this->admin)->put("/admin/staff/{$member->id}", [
            'name' => 'Renamed',
            'email' => $member->email,
            'password' => '',
            'role' => 'admin',
            'is_active' => false,
        ])->assertRedirect('/admin/staff');

        $member->refresh();
        $this->assertSame('Renamed', $member->name);
        $this->assertSame($hash, $member->password);
        $this->assertSame(UserRole::ADMIN, $member->role);
        $this->assertFalse($member->is_active);
    }

    public function test_admin_cannot_deactivate_or_demote_themselves(): void
    {
        $payload = ['name' => $this->admin->name, 'email' => $this->admin->email, 'password' => ''];

        $this->actingAs($this->admin)->put("/admin/staff/{$this->admin->id}", $payload + ['role' => 'admin', 'is_active' => false])
            ->assertSessionHas('error', 'You cannot remove your own admin access or deactivate yourself.');
        $this->actingAs($this->admin)->put("/admin/staff/{$this->admin->id}", $payload + ['role' => 'receptionist', 'is_active' => true])
            ->assertSessionHas('error');

        $this->assertTrue($this->admin->fresh()->is_active);
        $this->assertTrue($this->admin->fresh()->isAdmin());
    }

    public function test_cannot_edit_another_clinics_staff(): void
    {
        $outsider = User::factory()->create();

        $this->actingAs($this->admin)->get("/admin/staff/{$outsider->id}/edit")->assertForbidden();
    }
}
