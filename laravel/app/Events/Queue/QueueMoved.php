<?php

namespace App\Events\Queue;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** A doctor's line changed (someone joined, was called, left, ...), so positions may have shifted. */
final class QueueMoved implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    /** @param string $date the queue day, Y-m-d */
    public function __construct(public readonly int $doctorId, public readonly string $date) {}
}
