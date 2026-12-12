<?php

namespace App\Services;

use App\Models\QueueEntry;
use Carbon\CarbonInterface;

/** Signs the check-in QR link so only tokens issued by this clinic for today can be scanned in. */
final class QrSigner
{
    public function checkInUrl(QueueEntry $entry): string
    {
        return route('check-in.scan', [
            'token' => $entry->public_id,
            'sig' => $this->sign($entry->public_id, $entry->clinic_id, $entry->queue_date),
        ]);
    }

    public function isValid(string $publicId, int $clinicId, CarbonInterface $queueDate, string $signature): bool
    {
        return hash_equals($this->sign($publicId, $clinicId, $queueDate), $signature);
    }

    private function sign(string $publicId, int $clinicId, CarbonInterface $queueDate): string
    {
        $payload = implode('|', [$publicId, (string) $clinicId, $queueDate->format('Y-m-d')]);

        return substr(hash_hmac('sha256', $payload, (string) config('app.key')), 0, 32);
    }
}
