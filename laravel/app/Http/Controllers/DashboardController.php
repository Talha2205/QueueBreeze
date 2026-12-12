<?php

namespace App\Http\Controllers;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Enums\QueueStatus;
use App\Http\Controllers\Concerns\ScopesToClinic;
use App\Http\Controllers\Staff\WhatsAppController;
use App\Models\Doctor;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Services\Notifications\WhatsAppLinkBuilder;
use App\Services\Queue\QueueDateProvider;
use App\Services\Queue\QueueReader;
use App\Services\Queue\QueueService;
use App\Services\Sms\SmsGatewayHealth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    use ScopesToClinic;

    public function __construct(
        private readonly QueueReader $reader,
        private readonly QueueDateProvider $dates,
        private readonly WhatsAppLinkBuilder $links,
        private readonly SmsGatewayHealth $smsGateway,
    ) {}

    public function index(Request $request): Response
    {
        $clinic = $request->user()->clinic;
        $today = $this->dates->today();

        $statusCounts = QueueEntry::where('clinic_id', $clinic->id)
            ->where('queue_date', $today->toDateString())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $notificationCounts = NotificationLog::where('clinic_id', $clinic->id)
            ->where('created_at', '>=', $today)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $doctors = Doctor::where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->with('clinic')
            ->orderBy('name')
            ->get()
            ->map(function (Doctor $doctor) use ($today) {
                $summary = $this->reader->doctorSummary($doctor, $today);

                return [
                    'id' => $doctor->id,
                    'name' => $doctor->name,
                    'specialty' => $doctor->specialty,
                    'token_prefix' => $doctor->token_prefix,
                    'is_available_today' => $doctor->is_available_today,
                    'now_serving' => $summary['nowServing'],
                    'waiting' => $summary['waitingCount'],
                    'wait_text' => $summary['waitText'],
                ];
            });

        $recent = NotificationLog::with(['queueEntry:id,token_number,patient_name', 'user:id,name'])
            ->where('clinic_id', $clinic->id)
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (NotificationLog $log) => NotificationController::present($log));

        // Turn reminders go first: they lose their point if they wait behind "you joined" messages.
        $whatsappQueue = NotificationLog::with(['queueEntry:id,token_number,patient_name', 'clinic'])
            ->where('clinic_id', $clinic->id)
            ->where('channel', NotificationChannel::WHATSAPP)
            ->where('status', NotificationStatus::PENDING_MANUAL)
            ->whereHas('queueEntry', fn ($query) => $query->where('queue_date', $today->toDateString()))
            ->latest('id')
            ->get()
            ->sortBy(fn (NotificationLog $log) => in_array($log->type, [NotificationType::APPROACHING, NotificationType::CALLED], true) ? 0 : 1)
            ->values()
            ->map(fn (NotificationLog $log) => WhatsAppController::present($log, $this->links));

        return Inertia::render('dashboard', [
            'today' => $today->toDateString(),
            'stats' => [
                'waiting' => (int) (($statusCounts[QueueStatus::WAITING->value] ?? 0) + ($statusCounts[QueueStatus::CALLED->value] ?? 0)),
                'in_progress' => (int) ($statusCounts[QueueStatus::IN_PROGRESS->value] ?? 0),
                'completed' => (int) ($statusCounts[QueueStatus::COMPLETED->value] ?? 0),
                'notifications_sent' => (int) (($notificationCounts[NotificationStatus::SENT->value] ?? 0) + ($notificationCounts[NotificationStatus::SENT_MANUAL->value] ?? 0)),
                'notifications_failed' => (int) ($notificationCounts[NotificationStatus::FAILED->value] ?? 0),
            ],
            'doctors' => $doctors,
            'recentNotifications' => $recent,
            'whatsappQueue' => $whatsappQueue,
            'smsGateway' => $this->smsGateway->status(),
        ]);
    }

    public function toggleAvailability(Doctor $doctor, QueueService $queue): RedirectResponse
    {
        $this->authorizeClinic($doctor);

        $queue->setDoctorAvailability($doctor, ! $doctor->is_available_today);

        return back()->with('success', sprintf('%s is now %s online tokens.', $doctor->name, $doctor->is_available_today ? 'accepting' : 'not accepting'));
    }
}
