<?php

namespace Tests\Feature;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Models\Doctor;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Models\User;
use App\Services\Queue\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Staff of one clinic must never see or change another clinic's data. */
class TenancyTest extends TestCase
{
    use RefreshDatabase;

    private Doctor $doctor;

    private QueueEntry $entry;

    private User $outsider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->doctor = Doctor::factory()->create();
        $this->entry = app(QueueService::class)->joinOnline($this->doctor, 'Patient', '+923000000001', NotificationChannel::SMS);
        $this->outsider = User::factory()->admin()->create();
    }

    public static function foreignRequests(): array
    {
        return [
            'doctor queue' => ['get', '/doctors/{doctor}/queue'],
            'call next' => ['post', '/doctors/{doctor}/call-next'],
            'walk-in form' => ['get', '/doctors/{doctor}/walk-in'],
            'walk-in issue' => ['post', '/doctors/{doctor}/walk-in'],
            'availability' => ['post', '/doctors/{doctor}/availability'],
            'entry action' => ['post', '/entries/{entry}/call'],
            'priority form' => ['get', '/entries/{entry}/priority'],
            'priority mark' => ['post', '/entries/{entry}/priority'],
            'slip' => ['get', '/entries/{entry}/slip'],
            'resend' => ['post', '/notifications/{log}/resend'],
        ];
    }

    #[DataProvider('foreignRequests')]
    public function test_cross_clinic_access_is_forbidden(string $method, string $path): void
    {
        $log = NotificationLog::create([
            'clinic_id' => $this->doctor->clinic_id,
            'queue_entry_id' => $this->entry->id,
            'channel' => NotificationChannel::SMS,
            'type' => NotificationType::MANUAL,
            'recipient' => '+923000000001',
            'body' => 'Hi',
            'status' => NotificationStatus::FAILED,
        ]);

        $url = strtr($path, ['{doctor}' => $this->doctor->id, '{entry}' => $this->entry->id, '{log}' => $log->id]);

        $this->actingAs($this->outsider)->{$method}($url, ['name' => 'X', 'priority_reason' => 'Y'])->assertForbidden();
    }
}
