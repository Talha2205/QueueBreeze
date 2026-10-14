<?php

namespace App\Services\Notifications;

use App\Enums\NotificationType;
use App\Models\QueueEntry;

/** Patient-facing wording for automatic queue notifications. */
final class QueueMessageFactory
{
    public function build(QueueEntry $entry, NotificationType $type, int $position, string $waitText): string
    {
        $doctorName = $entry->doctor->name;

        return match ($type) {
            NotificationType::JOINED => sprintf(
                'QueueBreeze: Token %s confirmed with %s. You are %s in line. Estimated wait: %s. Track your token: %s',
                $entry->token_number,
                $doctorName,
                $this->ordinal($position),
                $waitText,
                route('patient.token', $entry->public_id),
            ),
            NotificationType::APPROACHING => sprintf(
                'Your turn is approaching. You are currently %s in line. Please return to the clinic. Token %s.',
                $this->ordinal($position),
                $entry->token_number,
            ),
            NotificationType::CALLED => sprintf(
                "Token %s, please proceed to %s's room.",
                $entry->token_number,
                $doctorName,
            ),
            NotificationType::MANUAL => throw new \LogicException('Manual messages are written by staff.'),
        };
    }

    private function ordinal(int $number): string
    {
        $suffix = match (true) {
            in_array($number % 100, [11, 12, 13], true) => 'th',
            1 === $number % 10 => 'st',
            2 === $number % 10 => 'nd',
            3 === $number % 10 => 'rd',
            default => 'th',
        };

        return $number.$suffix;
    }
}
