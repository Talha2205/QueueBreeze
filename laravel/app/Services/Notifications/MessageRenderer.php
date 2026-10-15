<?php

namespace App\Services\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use App\Models\Clinic;
use App\Models\MessageTemplate;
use App\Models\QueueEntry;
use App\Services\Queue\QueueReader;

/** Turns a clinic's message template into the text a patient receives. */
final class MessageRenderer
{
    public function __construct(private readonly QueueReader $reader) {}

    /** @return string|null null when the clinic switched this message off */
    public function render(QueueEntry $entry, NotificationType $type, NotificationChannel $channel): ?string
    {
        // Push has no wording of its own; it reuses the SMS text.
        $templateChannel = $channel === NotificationChannel::WHATSAPP ? NotificationChannel::WHATSAPP : NotificationChannel::SMS;

        $template = MessageTemplate::where('clinic_id', $entry->clinic_id)
            ->where('type', $type)
            ->where('channel', $templateChannel)
            ->first();

        if ($template !== null && ! $template->is_active) {
            return null;
        }

        return $this->fill($template->body ?? MessageTemplate::defaultBody($type, $templateChannel), $this->values($entry));
    }

    /** @param array<string, string> $values placeholder => text */
    public function fill(string $body, array $values): string
    {
        return strtr($body, $values);
    }

    /** @return array<string, string> believable values for previewing a template on the settings page */
    public function sampleValues(Clinic $clinic): array
    {
        return [
            '{clinic}' => $clinic->name,
            '{token}' => 'A007',
            '{doctor}' => $clinic->doctors()->orderBy('name')->value('name') ?? 'Dr. Ayesha Khan',
            '{position}' => self::ordinal(3),
            '{wait}' => $this->waitText(20, 25),
            '{now_serving}' => 'A004',
            '{link}' => route('patient.token', str_repeat('0', 40)),
        ];
    }

    public static function ordinal(int $number): string
    {
        $suffix = match (true) {
            in_array($number % 100, [11, 12, 13], true) => 'th',
            $number % 10 === 1 => 'st',
            $number % 10 === 2 => 'nd',
            $number % 10 === 3 => 'rd',
            default => 'th',
        };

        return $number.$suffix;
    }

    /** @return array<string, string> */
    private function values(QueueEntry $entry): array
    {
        $status = $this->reader->patientStatus($entry);

        return [
            '{clinic}' => $entry->clinic->name,
            '{token}' => $entry->token_number,
            '{doctor}' => $entry->doctor->name,
            '{position}' => $status['position'] === null ? '-' : self::ordinal($status['position']),
            '{wait}' => $this->waitText($status['waitLow'], $status['waitHigh']),
            '{now_serving}' => $status['nowServing'] ?? '-',
            '{link}' => route('patient.token', $entry->public_id),
        ];
    }

    /** "45-60 min": short, and a plain hyphen keeps SMS in the GSM alphabet (an en dash would make it Unicode, 70 chars per SMS). */
    private function waitText(int $low, int $high): string
    {
        return match (true) {
            $high <= 0 => 'a few min',
            $low === $high => "about {$low} min",
            default => "{$low}-{$high} min",
        };
    }
}
