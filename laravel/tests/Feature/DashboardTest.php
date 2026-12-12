<?php

namespace Tests\Feature;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\QueueStatus;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_stats_cover_only_today_in_this_clinic()
    {
        $user = User::factory()->create();
        $doctor = Doctor::factory()->for($user->clinic)->create(['name' => 'Dr. Ayesha Khan']);
        QueueEntry::factory()->for($doctor)->create(['token_number' => 'A001', 'status' => QueueStatus::IN_PROGRESS]);
        QueueEntry::factory()->for($doctor)->create(['status' => QueueStatus::WAITING]);
        QueueEntry::factory()->for($doctor)->create(['status' => QueueStatus::CALLED]);
        QueueEntry::factory()->for($doctor)->create(['status' => QueueStatus::COMPLETED]);
        QueueEntry::factory()->for($doctor)->create(['status' => QueueStatus::WAITING, 'queue_date' => today()->subDay()]);
        QueueEntry::factory()->create(['status' => QueueStatus::WAITING]);
        $this->log($user->clinic, NotificationStatus::SENT);
        $this->log($user->clinic, NotificationStatus::FAILED);
        $this->log(Clinic::factory()->create(), NotificationStatus::SENT);

        $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->where('stats.waiting', 2)
            ->where('stats.in_progress', 1)
            ->where('stats.completed', 1)
            ->where('stats.notifications_sent', 1)
            ->where('stats.notifications_failed', 1)
            ->has('doctors', 1)
            ->where('doctors.0.name', 'Dr. Ayesha Khan')
            ->where('doctors.0.now_serving', 'A001')
            ->where('doctors.0.waiting', 1)
            ->has('recentNotifications', 2));
    }

    public function test_availability_toggle_flips_online_tokens()
    {
        $user = User::factory()->create();
        $doctor = Doctor::factory()->for($user->clinic)->create();

        $this->actingAs($user)->post("/doctors/{$doctor->id}/availability")->assertRedirect()->assertSessionHas('success');

        $this->assertFalse($doctor->fresh()->is_available_today);
    }

    public function test_cannot_toggle_another_clinics_doctor()
    {
        $doctor = Doctor::factory()->create();

        $this->actingAs(User::factory()->create())->post("/doctors/{$doctor->id}/availability")->assertForbidden();

        $this->assertTrue($doctor->fresh()->is_available_today);
    }

    private function log(Clinic $clinic, NotificationStatus $status): void
    {
        NotificationLog::create([
            'clinic_id' => $clinic->id,
            'channel' => NotificationChannel::SMS,
            'type' => NotificationType::MANUAL,
            'recipient' => '+923001234567',
            'body' => 'Hi',
            'status' => $status,
        ]);
    }
}
