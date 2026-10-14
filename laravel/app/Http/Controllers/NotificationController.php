<?php

namespace App\Http\Controllers;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\QueueStatus;
use App\Http\Controllers\Concerns\ScopesToClinic;
use App\Http\Requests\SendNotificationRequest;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Services\Notifications\NotificationDispatcher;
use App\Services\Notifications\WhatsAppLinkBuilder;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    use ScopesToClinic;

    public function __construct(
        private readonly NotificationDispatcher $dispatcher,
        private readonly WhatsAppLinkBuilder $whatsApp,
    ) {}

    public function index(Request $request): Response
    {
        $clinicId = $request->user()->clinic_id;
        $filters = array_filter($request->only(['channel', 'status', 'date']));

        $logs = NotificationLog::with(['queueEntry:id,token_number,patient_name', 'user:id,name'])
            ->where('clinic_id', $clinicId)
            ->when($filters['channel'] ?? null, fn ($query, $channel) => $query->where('channel', $channel))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['date'] ?? null, fn ($query, $date) => $query->whereDate('created_at', $date))
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (NotificationLog $log) => self::present($log));

        $patients = QueueEntry::with('doctor:id,name')
            ->where('clinic_id', $clinicId)
            ->where('queue_date', today()->toDateString())
            ->whereIn('status', [QueueStatus::WAITING, QueueStatus::CALLED, QueueStatus::IN_PROGRESS])
            ->orderBy('doctor_id')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (QueueEntry $entry) => [
                'id' => $entry->id,
                'token_number' => $entry->token_number,
                'patient_name' => $entry->patient_name,
                'doctor_name' => $entry->doctor->name,
                'channel' => $entry->notification_channel?->value,
                'has_phone' => $entry->patient_phone !== null,
                'has_push' => $entry->fcm_token !== null,
            ]);

        return Inertia::render('notifications/index', [
            'logs' => $logs,
            'patients' => $patients,
            'filters' => (object) $filters,
        ]);
    }

    public function store(SendNotificationRequest $request): RedirectResponse
    {
        $user = $request->user();

        try {
            $log = $this->dispatcher->manual($user->clinic, $user, $request->channel(), $request->string('body')->trim(), $request->entry(), $request->phoneE164());
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('error', 'The message could not be sent. It is logged as failed and can be resent.');
        }

        if ($log->channel === NotificationChannel::WHATSAPP) {
            // Staff send it from the clinic's own WhatsApp; the page shows this link to open.
            return back()
                ->with('success', 'WhatsApp message ready. Open WhatsApp and press Send.')
                ->with('whatsapp', $this->whatsApp->forClinic($user->clinic, $log->recipient, $log->body));
        }

        return back()->with('success', $request->channel()->label().' message queued for delivery.');
    }

    public function resend(Request $request, NotificationLog $log): RedirectResponse
    {
        $this->authorizeClinic($log);

        if ($log->status !== NotificationStatus::FAILED || $log->channel === NotificationChannel::WHATSAPP) {
            return back()->with('error', 'Only failed SMS and push messages can be retried.');
        }

        try {
            $this->dispatcher->retry($log);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('error', 'Retrying failed again. Check the provider response for details.');
        }

        return back()->with('success', 'Message sent again.');
    }

    /** @return array<string, mixed> */
    public static function present(NotificationLog $log): array
    {
        return [
            'id' => $log->id,
            'channel' => $log->channel->value,
            'type' => $log->type->value,
            'attempts' => $log->attempts,
            'status' => $log->status->value,
            'recipient' => str_starts_with($log->recipient, '+') ? Phone::mask($log->recipient) : $log->recipient,
            'body' => $log->body,
            'provider_response' => $log->provider_response,
            // The log drivers mark messages sent without contacting the SMS gateway or Firebase.
            'logged_only' => str_starts_with((string) $log->provider_response, 'log-'),
            'token_number' => $log->queueEntry?->token_number,
            'patient_name' => $log->queueEntry?->patient_name,
            'sent_by' => $log->user?->name,
            'created_at' => $log->created_at->toIso8601String(),
        ];
    }
}
