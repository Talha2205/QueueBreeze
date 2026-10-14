<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\QueueEntry;
use App\Models\User;
use App\Services\QrSigner;
use App\Services\Queue\QueueDateProvider;
use App\Services\Queue\QueueReader;
use App\Services\Queue\QueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CheckInController extends Controller
{
    public function __construct(
        private readonly QueueService $queue,
        private readonly QueueReader $reader,
        private readonly QueueDateProvider $dates,
    ) {
    }

    public function index(Request $request): Response
    {
        $token = strtoupper(trim((string) $request->query('token', '')));
        if ('' === $token) {
            return $this->render($token, null);
        }

        $entry = QueueEntry::where('clinic_id', $request->user()->clinic_id)
            ->where('queue_date', $this->dates->today()->toDateString())
            ->where('token_number', $token)
            ->first();

        if (null === $entry) {
            return $this->render($token, null, sprintf('No token %s was issued today.', $token));
        }

        return $this->checkIn($entry, $request->user(), $token);
    }

    public function scan(Request $request, QrSigner $signer): Response|RedirectResponse
    {
        $entry = QueueEntry::where('public_id', (string) $request->query('token'))->first();

        if (null === $entry
            || $entry->clinic_id !== $request->user()->clinic_id
            || ! $signer->isValid($entry->public_id, $entry->clinic_id, $entry->queue_date, (string) $request->query('sig'))
        ) {
            return to_route('check-in')->with('error', 'That QR code is not valid for this clinic.');
        }

        if (! $entry->queue_date->isSameDay($this->dates->today())) {
            return to_route('check-in')->with('error', sprintf('Token %s was issued for %s, not today.', $entry->token_number, $entry->queue_date->format('d M Y')));
        }

        return $this->checkIn($entry, $request->user(), $entry->token_number);
    }

    private function checkIn(QueueEntry $entry, User $user, string $token): Response
    {
        $alreadyCheckedIn = $entry->checked_in;
        $this->queue->checkIn($entry, $user);
        $entry->refresh();
        $status = $this->reader->patientStatus($entry);

        return $this->render($token, [
            'id' => $entry->id,
            'token_number' => $entry->token_number,
            'patient_name' => $entry->patient_name,
            'doctor_id' => $entry->doctor_id,
            'doctor_name' => $entry->doctor->name,
            'status' => $entry->status->value,
            'checked_in' => $entry->checked_in,
            'already_checked_in' => $alreadyCheckedIn,
            'position' => $status['position'],
            'ahead' => $status['ahead'],
            'wait_text' => $status['waitText'],
        ]);
    }

    /** @param array<string, mixed>|null $result */
    private function render(string $token, ?array $result, ?string $error = null): Response
    {
        return Inertia::render('staff/check-in', ['token' => $token, 'result' => $result, 'error' => $error]);
    }
}
