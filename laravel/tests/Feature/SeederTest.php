<?php

namespace Tests\Feature;

use App\Enums\QueueSource;
use App\Enums\QueueStatus;
use App\Enums\UserRole;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\QueueEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_demo_clinic_doctors_and_logins(): void
    {
        $this->seed();

        $clinic = Clinic::where('slug', 'city-care')->firstOrFail();
        $admin = User::where('email', 'admin@queuebreeze.test')->firstOrFail();
        $reception = User::where('email', 'reception@queuebreeze.test')->firstOrFail();

        $this->assertSame(UserRole::ADMIN, $admin->role);
        $this->assertSame(UserRole::RECEPTIONIST, $reception->role);
        $this->assertTrue(Hash::check('Admin@12345', $admin->password));
        $this->assertTrue(Hash::check('Reception@123', $reception->password));
        $this->assertSame($clinic->id, $admin->clinic_id);
        $this->assertSame(3, Doctor::where('clinic_id', $clinic->id)->count());
        $this->assertFalse(Doctor::where('token_prefix', 'C')->first()->is_available_today);
    }

    public function test_seeder_creates_a_realistic_morning_queue(): void
    {
        $this->seed();

        $this->assertSame(5, QueueEntry::count());
        $this->assertSame('A003', QueueEntry::where('status', QueueStatus::IN_PROGRESS)->sole()->token_number);
        $this->assertSame(1, QueueEntry::where('source', QueueSource::WALK_IN)->count());
    }
}
