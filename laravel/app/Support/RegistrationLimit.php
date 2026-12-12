<?php

namespace App\Support;

use App\Models\Clinic;
use App\Models\QueueEntry;
use App\Models\User;

/**
 * Optional cap on how many clinics, users and patient queue entries can exist,
 * used while the app is being tested. Disabled when the limit is 0 or empty.
 */
class RegistrationLimit
{
    public const MESSAGE = 'Registration is paused: this test version has reached its limit. Please contact the team.';

    public static function limit(): int
    {
        return max(0, (int) config('limits.registrations'));
    }

    public static function signupFull(): bool
    {
        return self::reached(Clinic::class) || self::reached(User::class);
    }

    public static function patientsFull(): bool
    {
        return self::reached(QueueEntry::class);
    }

    /** @param class-string<\Illuminate\Database\Eloquent\Model> $model */
    private static function reached(string $model): bool
    {
        $limit = self::limit();

        return $limit > 0 && $model::query()->count() >= $limit;
    }
}
