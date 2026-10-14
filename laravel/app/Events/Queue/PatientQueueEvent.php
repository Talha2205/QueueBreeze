<?php

namespace App\Events\Queue;

use App\Models\QueueEntry;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** Something happened to one patient's token. Listeners only hear about it once the queue change is committed. */
abstract class PatientQueueEvent implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly QueueEntry $entry) {}
}
