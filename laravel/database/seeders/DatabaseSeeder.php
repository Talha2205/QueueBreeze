<?php

namespace Database\Seeders;

use App\Enums\NotificationChannel;
use App\Enums\UserRole;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\User;
use App\Services\Queue\QueueService;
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

        // Clinics get their templates when created; the seeder also backfills any older ones.
        $this->call(MessageTemplateSeeder::class);

        $general = $this->doctor($clinic, 'Dr. Ayesha Khan', 'General Physician', 'A', 10);
        $children = $this->doctor($clinic, 'Dr. Bilal Ahmed', 'Pediatrics', 'B', 15);
        $this->doctor($clinic, 'Dr. Sana Malik', 'Dermatology', 'C', 12)->update(['is_available_today' => false]);

        $admin = User::create([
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

        // A realistic morning: a few online tokens, a walk-in, and one patient already with the doctor.
        $queue = app(QueueService::class);
        $queue->joinOnline($general, 'Usman Tariq', '+923001234501', NotificationChannel::WHATSAPP);
        $queue->joinOnline($general, 'Hina Javed', '+923001234502', NotificationChannel::SMS);
        $queue->addStaffEntry($general, $admin, 'Rashid Ali', null, null, null);
        $queue->joinOnline($general, 'Fatima Noor', '+923001234503', NotificationChannel::WHATSAPP);
        $queue->joinOnline($children, 'Ahmed Raza (child)', '+923001234504', NotificationChannel::SMS);

        $first = $queue->callNext($general, $admin);
        $queue->start($first, $admin);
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
