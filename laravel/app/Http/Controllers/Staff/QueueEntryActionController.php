<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\ScopesToClinic;
use App\Http\Controllers\Controller;
use App\Models\QueueEntry;
use App\Services\Queue\QueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class QueueEntryActionController extends Controller
{
    use ScopesToClinic;

    public const ACTIONS = 'call|start|complete|skip|recall|cancel|check-in';

    public function __invoke(Request $request, QueueEntry $entry, string $action, QueueService $queue): RedirectResponse
    {
        $this->authorizeClinic($entry);
        $user = $request->user();

        match ($action) {
            'call' => $queue->call($entry, $user),
            'start' => $queue->start($entry, $user),
            'complete' => $queue->complete($entry, $user),
            'skip' => $queue->skip($entry, $user),
            'recall' => $queue->recall($entry, $user),
            'cancel' => $queue->cancel($entry, $user),
            'check-in' => $queue->checkIn($entry, $user),
        };

        return to_route('doctors.queue', $entry->doctor_id);
    }
}
