<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\ScopesToClinic;
use App\Http\Controllers\Controller;
use App\Models\QueueEntry;
use App\Services\Queue\QueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PriorityController extends Controller
{
    use ScopesToClinic;

    public function create(QueueEntry $entry): Response
    {
        $this->authorizeClinic($entry);

        return Inertia::render('staff/mark-priority', [
            'entry' => $entry->only(['id', 'token_number', 'patient_name', 'doctor_id']) + ['doctor_name' => $entry->doctor->name],
        ]);
    }

    public function store(Request $request, QueueEntry $entry, QueueService $queue): RedirectResponse
    {
        $this->authorizeClinic($entry);

        $validated = $request->validate(
            ['priority_reason' => ['required', 'string', 'max:255']],
            ['priority_reason.required' => 'Please give a short reason for the priority.'],
        );

        $queue->markPriority($entry, trim($validated['priority_reason']), $request->user());

        return to_route('doctors.queue', $entry->doctor_id)->with('success', sprintf('Token %s moved up as priority.', $entry->token_number));
    }
}
