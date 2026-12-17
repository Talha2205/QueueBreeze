<?php

namespace App\Http\Controllers\Staff;

use App\Exceptions\Queue\InvalidQueueTransition;
use App\Http\Controllers\Controller;
use App\Models\QueueEntry;
use App\Models\User;
use App\Services\Notifications\WhatsAppOutbox;
use App\Services\QrSigner;
use App\Services\Queue\QueueDateProvider;
use App\Services\Queue\QueueReader;
use App\Services\Queue\QueueService;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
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
        private readonly WhatsAppOutbox $outbox,
    ) {}

    /** The page only shows data; checking in is a POST, so refreshing never checks anyone in. */
    public function index(Request $request): Response
    {
        $clinicId = $request->user()->clinic_id;

        return Inertia::render('staff/check-in', [
            'token' => $this->normalize($request->query('token')),
            'result' => fn () => $request->session()->get('check_in'),
            'patients' => fn () => $this->patients($clinicId),
            'whatsappQueue' => fn () => $this->outbox->pending($clinicId),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $token = $this->normalize($request->validate(['token' => ['required', 'string', 'max:100']])['token']);

        $entry = QueueEntry::where('clinic_id', $request->user()->clinic_id)
            ->where('queue_date', $this->dates->today()->toDateString())
            ->where('token_number', $token)
            ->first();

        if ($entry === null) {
            return response()->json(['message' => sprintf('No token %s was issued today.', $token)], 422);
        }

        return response()->json($this->checkIn($entry, $request->user()));
    }

    /** Opened by a camera app from the QR code on the patient's phone. */
    public function scan(Request $request, QrSigner $signer): RedirectResponse
    {
        $entry = QueueEntry::where('public_id', (string) $request->query('token'))->first();

        if ($entry === null
            || $entry->clinic_id !== $request->user()->clinic_id
            || ! $signer->isValid($entry->public_id, $entry->clinic_id, $entry->queue_date, (string) $request->query('sig'))
        ) {
            return to_route('check-in')->with('error', 'That QR code is not valid for this clinic.');
        }

        if (! $entry->queue_date->isSameDay($this->dates->today())) {
            return to_route('check-in')->with('error', sprintf('Token %s was issued for %s, not today.', $entry->token_number, $entry->queue_date->format('d M Y')));
        }

        try {
            return to_route('check-in')->with('check_in', $this->checkIn($entry, $request->user()));
        } catch (InvalidQueueTransition $exception) {
            return to_route('check-in')->with('error', $exception->getMessage());
        }
    }

    /** @return array{id: int, token_number: string, patient_name: string, already_checked_in: bool} */
    private function checkIn(QueueEntry $entry, User $user): array
    {
        $alreadyCheckedIn = $entry->checked_in;

        if ($entry->status->isActive()) {
            $this->queue->checkIn($entry, $user);
            $entry->refresh();
        }

        if (! $entry->status->isActive()) {
            throw new InvalidQueueTransition(sprintf('Token %s is %s, so it cannot be checked in.', $entry->token_number, $entry->status->label()));
        }

        return [
            'id' => $entry->id,
            'token_number' => $entry->token_number,
            'patient_name' => $entry->patient_name,
            'already_checked_in' => $alreadyCheckedIn,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function patients(int $clinicId): array
    {
        return array_map(fn (array $row) => [
            'id' => $row['entry']->id,
            'token_number' => $row['entry']->token_number,
            'patient_name' => $row['entry']->patient_name,
            'phone' => $row['entry']->patient_phone === null ? null : Phone::mask($row['entry']->patient_phone),
            'doctor_id' => $row['entry']->doctor_id,
            'doctor_name' => $row['entry']->doctor->name,
            'status' => $row['entry']->status->value,
            'is_priority' => $row['entry']->is_priority,
            'checked_in' => $row['entry']->checked_in,
            'checked_in_at' => $row['entry']->checked_in_at?->format('H:i'),
            'position' => $row['position'],
            'wait_text' => $row['waitText'],
        ], $this->reader->openRows($clinicId, $this->dates->today()));
    }

    private function normalize(mixed $token): string
    {
        return is_string($token) ? strtoupper(trim($token)) : '';
    }
}
