<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\ScopesToClinic;
use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Services\Notifications\WhatsAppOutbox;
use App\Services\Queue\QueueDateProvider;
use App\Services\Queue\QueueReader;
use App\Services\Queue\QueueService;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DoctorQueueController extends Controller
{
    use ScopesToClinic;

    public function __construct(
        private readonly QueueService $queue,
        private readonly QueueReader $reader,
        private readonly QueueDateProvider $dates,
        private readonly WhatsAppOutbox $outbox,
    ) {}

    public function show(Doctor $doctor): Response
    {
        $this->authorizeClinic($doctor);
        $date = $this->dates->today();

        $rows = array_map(fn (array $row) => [
            'id' => $row['entry']->id,
            'position' => $row['position'],
            'token_number' => $row['entry']->token_number,
            'patient_name' => $row['entry']->patient_name,
            'phone' => $row['entry']->patient_phone === null ? null : Phone::mask($row['entry']->patient_phone),
            'has_phone' => $row['entry']->patient_phone !== null,
            'status' => $row['entry']->status->value,
            'source' => $row['entry']->source->value,
            'is_priority' => $row['entry']->is_priority,
            'priority_reason' => $row['entry']->priority_reason,
            'checked_in' => $row['entry']->checked_in,
            'joined_at' => $row['entry']->joined_at->format('H:i'),
        ], $this->reader->doctorRows($doctor, $date));

        return Inertia::render('staff/doctor-queue', [
            'doctor' => $doctor->only(['id', 'name', 'specialty', 'token_prefix', 'is_available_today']),
            'summary' => $this->reader->doctorSummary($doctor, $date),
            'rows' => $rows,
            'whatsappQueue' => $this->outbox->pending($doctor->clinic_id, $doctor->id),
        ]);
    }

    public function callNext(Request $request, Doctor $doctor): RedirectResponse
    {
        $this->authorizeClinic($doctor);

        $entry = $this->queue->callNext($doctor, $request->user());

        return to_route('doctors.queue', $doctor)->with('success', $entry === null
            ? 'Nobody is waiting for this doctor.'
            : sprintf('Called token %s (%s).', $entry->token_number, $entry->patient_name));
    }
}
