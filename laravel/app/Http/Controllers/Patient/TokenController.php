<?php

namespace App\Http\Controllers\Patient;

use App\Exceptions\Queue\InvalidQueueTransition;
use App\Http\Controllers\Controller;
use App\Models\QueueEntry;
use App\Services\QrSigner;
use App\Services\Queue\QueueReader;
use App\Services\Queue\QueueService;
use App\Support\PakistaniPhone;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/** The patient's private token page. The 40-hex public id in the URL is the only credential. */
class TokenController extends Controller
{
    public function __construct(
        private readonly QueueReader $reader,
        private readonly QueueService $queue,
    ) {
    }

    public function show(string $publicId): Response
    {
        $entry = $this->find($publicId);

        return Inertia::render('patient/token', [
            'entry' => [
                'public_id' => $entry->public_id,
                'token_number' => $entry->token_number,
                'patient_name' => $entry->patient_name,
                'doctor_name' => $entry->doctor->name,
                'clinic_name' => $entry->clinic->name,
                'status' => $entry->status->value,
                'status_label' => $entry->status->label(),
                'checked_in' => $entry->checked_in,
                'queue_date' => $entry->queue_date->toDateString(),
                'phone_masked' => null === $entry->patient_phone ? null : PakistaniPhone::mask($entry->patient_phone),
                'channel' => $entry->notification_channel?->value,
                'has_push' => null !== $entry->fcm_token,
            ],
            'status' => $this->reader->patientStatus($entry),
        ]);
    }

    public function qr(string $publicId, QrSigner $signer): HttpResponse
    {
        $entry = $this->find($publicId);
        $result = (new Builder(writer: new PngWriter(), data: $signer->checkInUrl($entry), size: 300, margin: 10))->build();

        return response($result->getString(), 200, [
            'Content-Type' => $result->getMimeType(),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function cancel(string $publicId): RedirectResponse
    {
        $entry = $this->find($publicId);

        try {
            $this->queue->cancel($entry, null);
        } catch (InvalidQueueTransition) {
            return to_route('patient.token', $publicId)->with('error', 'This token can no longer be cancelled.');
        }

        return to_route('patient.token', $publicId)->with('success', 'Your token has been cancelled.');
    }

    public function storePushToken(Request $request, string $publicId): HttpResponse
    {
        $validated = $request->validate(['token' => ['required', 'string', 'max:4096']]);

        $this->find($publicId)->update(['fcm_token' => $validated['token']]);

        return response()->noContent();
    }

    public function serviceWorker(): HttpResponse
    {
        return response()
            ->view('firebase-sw', ['config' => config('services.firebase_web')])
            ->header('Content-Type', 'application/javascript; charset=UTF-8')
            ->header('Service-Worker-Allowed', '/');
    }

    private function find(string $publicId): QueueEntry
    {
        return QueueEntry::with(['doctor.clinic', 'clinic'])->where('public_id', $publicId)->firstOrFail();
    }
}
