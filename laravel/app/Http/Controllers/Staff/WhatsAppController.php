<?php

namespace App\Http\Controllers\Staff;

use App\Enums\NotificationChannel;
use App\Enums\NotificationStatus;
use App\Enums\NotificationType;
use App\Http\Controllers\Concerns\ScopesToClinic;
use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Services\Notifications\MessageRenderer;
use App\Services\Notifications\WhatsAppLinkBuilder;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** WhatsApp is sent by staff from the clinic's own account: we prepare the link, they press Send, we record it. */
class WhatsAppController extends Controller
{
    use ScopesToClinic;

    public function __construct(
        private readonly MessageRenderer $renderer,
        private readonly WhatsAppLinkBuilder $links,
    ) {}

    public function markSent(Request $request, NotificationLog $log): RedirectResponse
    {
        return $this->close($log, NotificationStatus::SENT_MANUAL, ['user_id' => $request->user()->id, 'sent_at' => now()]);
    }

    public function dismiss(Request $request, NotificationLog $log): RedirectResponse
    {
        return $this->close($log, NotificationStatus::DISMISSED, ['user_id' => $request->user()->id]);
    }

    /** Every message the receptionist could send this patient right now, as ready-to-open links. */
    public function links(QueueEntry $entry): JsonResponse
    {
        $this->authorizeWhatsApp($entry);

        $messages = [];
        foreach (NotificationType::automatic() as $type) {
            $body = $this->renderer->render($entry, $type, NotificationChannel::WHATSAPP);
            if ($body !== null) {
                $messages[] = [
                    'type' => $type->value,
                    'label' => $type->label(),
                    'url' => $this->links->forClinic($entry->clinic, $entry->patient_phone, $body),
                ];
            }
        }

        return response()->json(['messages' => $messages]);
    }

    /** The clinic's messages filled in for this patient, so staff can start from a template on the Notifications page. */
    public function messages(Request $request, QueueEntry $entry): JsonResponse
    {
        $this->authorizeClinic($entry);
        $channel = NotificationChannel::from($request->validate([
            'channel' => ['required', Rule::enum(NotificationChannel::class)],
        ])['channel']);

        $messages = [];
        foreach (NotificationType::automatic() as $type) {
            $body = $this->renderer->render($entry, $type, $channel);
            if ($body !== null) {
                $messages[] = ['type' => $type->value, 'label' => $type->label(), 'body' => $body];
            }
        }

        return response()->json(['messages' => $messages]);
    }

    /** Records a template the receptionist just opened in WhatsApp from the queue table. */
    public function logManual(Request $request, QueueEntry $entry): Response
    {
        $this->authorizeWhatsApp($entry);
        $type = NotificationType::from($request->validate([
            'type' => ['required', Rule::in(array_map(fn (NotificationType $type) => $type->value, NotificationType::automatic()))],
        ])['type']);

        $sent = [
            'user_id' => $request->user()->id,
            'body' => $this->renderer->render($entry, $type, NotificationChannel::WHATSAPP) ?? '',
            'status' => NotificationStatus::SENT_MANUAL,
            'sent_at' => now(),
        ];

        // If the same message is waiting on the dashboard, this send takes care of it.
        $pending = NotificationLog::where('queue_entry_id', $entry->id)
            ->where('channel', NotificationChannel::WHATSAPP)
            ->where('type', $type)
            ->where('status', NotificationStatus::PENDING_MANUAL)
            ->latest('id')
            ->first();

        $pending !== null
            ? $pending->update($sent)
            : NotificationLog::create($sent + [
                'clinic_id' => $entry->clinic_id,
                'queue_entry_id' => $entry->id,
                'channel' => NotificationChannel::WHATSAPP,
                'type' => $type,
                'recipient' => $entry->patient_phone,
            ]);

        return response()->noContent();
    }

    /** @return array<string, mixed> a "WhatsApp to send" row; the full number only appears inside the link */
    public static function present(NotificationLog $log, WhatsAppLinkBuilder $links): array
    {
        return [
            'id' => $log->id,
            'type' => $log->type->value,
            'type_label' => $log->type->label(),
            'token_number' => $log->queueEntry?->token_number,
            'patient_name' => $log->queueEntry?->patient_name,
            'recipient' => Phone::mask($log->recipient),
            'body' => $log->body,
            'url' => $links->forClinic($log->clinic, $log->recipient, $log->body),
            'created_at' => $log->created_at->toIso8601String(),
        ];
    }

    /** @param array<string, mixed> $attributes */
    private function close(NotificationLog $log, NotificationStatus $status, array $attributes): RedirectResponse
    {
        $this->authorizeClinic($log);

        // Conditional update: two receptionists clicking the same row record it once.
        $updated = NotificationLog::whereKey($log->id)
            ->where('status', NotificationStatus::PENDING_MANUAL)
            ->update(['status' => $status] + $attributes);

        return $updated === 1
            ? back()
            : back()->with('error', 'That WhatsApp message was already handled.');
    }

    private function authorizeWhatsApp(QueueEntry $entry): void
    {
        $this->authorizeClinic($entry);
        abort_if($entry->patient_phone === null, 422, 'This patient has no phone number.');
    }
}
