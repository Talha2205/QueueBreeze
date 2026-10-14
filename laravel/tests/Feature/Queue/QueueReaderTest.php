<?php

namespace Tests\Feature\Queue;

use App\Enums\NotificationChannel;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\User;
use App\Services\Queue\QueueReader;
use App\Services\Queue\QueueService;
use App\Services\QrSigner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QueueReaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_status_and_doctor_summary(): void
    {
        $clinic = Clinic::factory()->create(['wait_range_buffer_percent' => 25]);
        $doctor = Doctor::factory()->for($clinic)->create(['token_prefix' => 'A', 'avg_consultation_minutes' => 10]);
        $staff = User::factory()->for($clinic)->create();
        $queue = app(QueueService::class);
        $first = $queue->joinOnline($doctor, 'One', '+923000000001', NotificationChannel::SMS);
        $queue->joinOnline($doctor, 'Two', '+923000000002', NotificationChannel::SMS);
        $third = $queue->joinOnline($doctor, 'Three', '+923000000003', NotificationChannel::SMS);
        $queue->callNext($doctor, $staff);
        $queue->start($first->fresh(), $staff);

        $reader = app(QueueReader::class);
        $status = $reader->patientStatus($third->fresh());

        $this->assertSame(2, $status['position']);
        $this->assertSame(1, $status['ahead']);
        $this->assertSame('10–15 minutes', $status['waitText']);
        $this->assertSame('A001', $status['nowServing']);

        $summary = $reader->doctorSummary($doctor, today()->toImmutable());
        $this->assertSame('A001', $summary['nowServing']);
        $this->assertSame(2, $summary['waitingCount']);

        $rows = $reader->doctorRows($doctor, today()->toImmutable());
        $this->assertSame(['A001', 'A002', 'A003'], array_map(fn ($row) => $row['entry']->token_number, $rows));
        $this->assertSame([null, 1, 2], array_column($rows, 'position'));
    }

    public function test_qr_signature_round_trip(): void
    {
        $doctor = Doctor::factory()->create(['token_prefix' => 'Q']);
        $entry = app(QueueService::class)->joinOnline($doctor, 'Scan Me', '+923000000009', NotificationChannel::SMS);
        $signer = app(QrSigner::class);

        parse_str((string) parse_url($signer->checkInUrl($entry), PHP_URL_QUERY), $query);

        $this->assertSame($entry->public_id, $query['token']);
        $this->assertTrue($signer->isValid($entry->public_id, $entry->clinic_id, $entry->queue_date, $query['sig']));
        $this->assertFalse($signer->isValid($entry->public_id, $entry->clinic_id + 1, $entry->queue_date, $query['sig']));
        $this->assertFalse($signer->isValid($entry->public_id, $entry->clinic_id, $entry->queue_date, 'forged'));
    }
}
