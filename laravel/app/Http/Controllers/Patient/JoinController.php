<?php

namespace App\Http\Controllers\Patient;

use App\Enums\NotificationChannel;
use App\Exceptions\Queue\DoctorUnavailable;
use App\Exceptions\Queue\DuplicateToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\JoinQueueRequest;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Services\Queue\QueueDateProvider;
use App\Services\Queue\QueueReader;
use App\Services\Queue\QueueService;
use App\Support\RegistrationLimit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JoinController extends Controller
{
    private const NOT_ACCEPTING = 'That doctor is not accepting tokens right now. Please choose another.';

    public function __construct(
        private readonly QueueReader $reader,
        private readonly QueueService $queue,
        private readonly QueueDateProvider $dates,
    ) {}

    public function chooseDoctor(Request $request): Response
    {
        $clinics = Clinic::where('is_active', true)->orderBy('id')->get(['id', 'name', 'slug', 'address']);
        $clinic = $clinics->firstWhere('slug', $request->query('clinic')) ?? $clinics->first();

        $doctors = $clinic === null ? collect() : Doctor::with('clinic')
            ->where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->orderByDesc('is_available_today')
            ->orderBy('name')
            ->get()
            ->map(function (Doctor $doctor) {
                $summary = $this->reader->doctorSummary($doctor, $this->dates->today());

                return [
                    'id' => $doctor->id,
                    'name' => $doctor->name,
                    'specialty' => $doctor->specialty,
                    'accepting' => $this->isAcceptingTokens($doctor),
                    'now_serving' => $summary['nowServing'],
                    'waiting' => $summary['waitingCount'],
                    'wait_text' => $summary['waitText'],
                ];
            });

        return Inertia::render('patient/join', [
            'clinics' => $clinics,
            'clinic' => $clinic,
            'doctors' => $doctors,
        ]);
    }

    public function details(Request $request): Response|RedirectResponse
    {
        $doctor = Doctor::with('clinic')->find($request->integer('doctor'));
        if ($doctor === null || ! $this->isAcceptingTokens($doctor)) {
            return to_route('join')->with('error', self::NOT_ACCEPTING);
        }

        return Inertia::render('patient/join-details', [
            'doctor' => $doctor->only(['id', 'name', 'specialty']) + ['clinic_name' => $doctor->clinic->name, 'country' => $doctor->clinic->country],
        ]);
    }

    public function submit(JoinQueueRequest $request): RedirectResponse
    {
        if (RegistrationLimit::patientsFull()) {
            return to_route('join')->with('error', RegistrationLimit::MESSAGE);
        }

        $doctor = Doctor::with('clinic')->findOrFail($request->integer('doctor_id'));

        try {
            $entry = $this->queue->joinOnline($doctor, trim($request->string('name')), $request->phoneE164(), NotificationChannel::from($request->input('channel')));
        } catch (DuplicateToken $exception) {
            return to_route('patient.token', $exception->entry->public_id)
                ->with('success', sprintf('You already have token %s with this doctor today. Here it is.', $exception->entry->token_number));
        } catch (DoctorUnavailable $exception) {
            return to_route('join')->with('error', $exception->getMessage());
        }

        return to_route('patient.token', $entry->public_id);
    }

    private function isAcceptingTokens(Doctor $doctor): bool
    {
        return $doctor->is_active && $doctor->is_available_today && $doctor->clinic->is_active;
    }
}
