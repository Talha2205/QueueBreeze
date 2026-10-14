<?php

namespace App\Exceptions\Queue;

use App\Models\QueueEntry;

final class DuplicateToken extends QueueException
{
    public function __construct(public readonly QueueEntry $entry)
    {
        parent::__construct(sprintf('You already have token %s with this doctor today.', $entry->token_number));
    }
}
