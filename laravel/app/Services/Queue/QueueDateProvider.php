<?php

namespace App\Services\Queue;

use Carbon\CarbonImmutable;

/** The clinic's "today", in the application timezone (Asia/Karachi). */
final class QueueDateProvider
{
    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config('app.timezone'))->startOfDay();
    }
}
