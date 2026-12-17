<?php

namespace App\Services\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Http\Controllers\Staff\WhatsAppController;
use App\Models\NotificationLog;
use App\Services\Queue\QueueDateProvider;

/** Today's WhatsApp messages that are written and waiting for staff to press Send. */
final class WhatsAppOutbox
{
    public function __construct(
        private readonly QueueDateProvider $dates,
        private readonly WhatsAppLinkBuilder $links,
    ) {}

    /** @return list<array<string, mixed>> the clinic's waiting messages, or only those for one doctor's patients */
    public function pending(int $clinicId, ?int $doctorId = null): array
    {
        $today = $this->dates->today()->toDateString();

        // Turn reminders go first: they lose their point if they wait behind "you joined" messages.
        return NotificationLog::with(['queueEntry:id,token_number,patient_name', 'clinic'])
            ->where('clinic_id', $clinicId)
            ->where('channel', NotificationChannel::WHATSAPP)
            ->where('status', NotificationStatus::PENDING_MANUAL)
            ->whereHas('queueEntry', fn ($query) => $query
                ->where('queue_date', $today)
                ->when($doctorId !== null, fn ($query) => $query->where('doctor_id', $doctorId)))
            ->latest('id')
            ->get()
            ->sortBy(fn (NotificationLog $log) => in_array($log->type, [NotificationType::APPROACHING, NotificationType::CALLED], true) ? 0 : 1)
            ->values()
            ->map(fn (NotificationLog $log) => WhatsAppController::present($log, $this->links))
            ->all();
    }
}
