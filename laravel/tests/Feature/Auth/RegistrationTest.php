<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\Clinic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered()
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register_with_their_clinic()
    {
        $response = $this->post('/register', [
            'clinic_name' => 'Sunrise Family Clinic',
            'country' => 'GB',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame(UserRole::ADMIN, $user->role);
        $this->assertSame('Sunrise Family Clinic', $user->clinic->name);
        $this->assertSame('sunrise-family-clinic', $user->clinic->slug);
        $this->assertSame('GB', $user->clinic->country);
    }

    public function test_clinic_slug_is_made_unique()
    {
        Clinic::factory()->create(['name' => 'Sunrise', 'slug' => 'sunrise']);

        $this->post('/register', [
            'clinic_name' => 'Sunrise',
            'country' => 'PK',
            'name' => 'Second Owner',
            'email' => 'second@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertSame('sunrise-2', User::where('email', 'second@example.com')->firstOrFail()->clinic->slug);
    }

    public function test_clinic_name_is_required()
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors('clinic_name');
        $this->assertGuest();
        $this->assertSame(0, Clinic::count());
    }

    public function test_country_must_be_a_real_one()
    {
        $this->post('/register', [
            'clinic_name' => 'Sunrise',
            'country' => 'XX',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('country');

        $this->assertGuest();
    }
}
