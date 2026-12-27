<?php

namespace Tests\Feature\Admin;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\QueueStatus;
use App\Models\Doctor;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_for_a_chosen_date(): void
    {
        $admin = User::factory()->admin()->create();
        $doctor = Doctor::factory()->for($admin->clinic)->create(['name' => 'Dr. Ayesha Khan']);
        $date = today()->subDay();
        QueueEntry::factory()->for($doctor)->create(['queue_date' => $date, 'status' => QueueStatus::COMPLETED]);
        QueueEntry::factory()->for($doctor)->walkIn()->create(['queue_date' => $date, 'status' => QueueStatus::CANCELLED]);
        QueueEntry::factory()->for($doctor)->create(['status' => QueueStatus::WAITING]);
        QueueEntry::factory()->create(['queue_date' => $date]);
        NotificationLog::create([
            'clinic_id' => $admin->clinic_id,
            'channel' => NotificationChannel::WHATSAPP,
            'type' => NotificationType::JOINED,
            'recipient' => '+923000000000',
            'body' => 'Hi',
            'status' => NotificationStatus::SENT,
        ])->forceFill(['created_at' => $date->copy()->setTime(10, 0)])->save();

        $this->actingAs($admin)->get('/admin/reports?date='.$date->toDateString())->assertInertia(fn (Assert $page) => $page
            ->component('admin/reports')
            ->where('date', $date->toDateString())
            ->where('summary.total', 2)
            ->where('summary.served', 1)
            ->where('summary.walkIns', 1)
            ->where('summary.cancelled', 1)
            ->has('byDoctor', 1)
            ->has('byHour.0.total')
            ->where('byDoctor.0.doctor_name', 'Dr. Ayesha Khan')
            ->where('notifications.WHATSAPP.SENT', 1));
    }

    public function test_report_defaults_to_today_and_ignores_bad_dates(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/reports?date=not-a-date')->assertInertia(fn (Assert $page) => $page
            ->where('date', today()->toDateString())
            ->where('summary.total', 0));
    }
}
