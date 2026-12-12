<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\ScopesToClinic;
use App\Http\Controllers\Controller;
use App\Models\QueueEntry;
use App\Services\Queue\QueueReader;
use Inertia\Inertia;
use Inertia\Response;

class TokenSlipController extends Controller
{
    use ScopesToClinic;

    public function __invoke(QueueEntry $entry, QueueReader $reader): Response
    {
        $this->authorizeClinic($entry);

        return Inertia::render('staff/token-slip', [
            'entry' => [
                'id' => $entry->id,
                'public_id' => $entry->public_id,
                'token_number' => $entry->token_number,
                'patient_name' => $entry->patient_name,
                'doctor_id' => $entry->doctor_id,
                'doctor_name' => $entry->doctor->name,
                'clinic_name' => $entry->clinic->name,
                'joined_at' => $entry->joined_at->format('d M Y H:i'),
                'tracking_url' => route('patient.token', $entry->public_id),
            ],
            'status' => $reader->patientStatus($entry),
        ]);
    }
}
