<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public const ADMIN_EMAIL = 'admin@queuebreeze.test';
    public const ADMIN_PASSWORD = 'Admin@12345';
    public const RECEPTIONIST_EMAIL = 'reception@queuebreeze.test';
    public const RECEPTIONIST_PASSWORD = 'Reception@123';

    public function run(): void
    {
        $clinic = Clinic::create([
            'name' => 'City Care Clinic',
            'slug' => 'city-care',
            'address' => '12 Main Boulevard, Gulberg, Lahore',
            'phone' => '+92 42 3500 0000',
        ]);

        $this->doctor($clinic, 'Dr. Ayesha Khan', 'General Physician', 'A', 10);
        $this->doctor($clinic, 'Dr. Bilal Ahmed', 'Pediatrics', 'B', 15);
        $this->doctor($clinic, 'Dr. Sana Malik', 'Dermatology', 'C', 12)->update(['is_available_today' => false]);

        User::create([
            'clinic_id' => $clinic->id,
            'name' => 'Clinic Admin',
            'email' => self::ADMIN_EMAIL,
            'password' => self::ADMIN_PASSWORD,
            'role' => UserRole::ADMIN,
        ]);

        User::create([
            'clinic_id' => $clinic->id,
            'name' => 'Front Desk',
            'email' => self::RECEPTIONIST_EMAIL,
            'password' => self::RECEPTIONIST_PASSWORD,
            'role' => UserRole::RECEPTIONIST,
        ]);
    }

    private function doctor(Clinic $clinic, string $name, string $specialty, string $prefix, int $minutes): Doctor
    {
        return Doctor::create([
            'clinic_id' => $clinic->id,
            'name' => $name,
            'specialty' => $specialty,
            'token_prefix' => $prefix,
            'avg_consultation_minutes' => $minutes,
        ]);
    }
}
