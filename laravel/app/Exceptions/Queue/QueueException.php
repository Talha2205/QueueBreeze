<?php

namespace App\Exceptions\Queue;

/** A queue rule was broken; the message is safe to show to staff or patients. */
class QueueException extends \RuntimeException
{
}
