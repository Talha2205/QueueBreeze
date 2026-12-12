<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\ScopesToClinic;
use App\Http\Controllers\Controller;
use App\Http\Requests\StaffEntryRequest;
use App\Models\Doctor;
use App\Services\Queue\QueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WalkInController extends Controller
{
    use ScopesToClinic;

    public function create(Request $request, Doctor $doctor): Response
    {
        $this->authorizeClinic($doctor);

        return Inertia::render('staff/walk-in', [
            'doctor' => $doctor->only(['id', 'name', 'specialty']),
            'priority' => $request->boolean('priority'),
        ]);
    }

    public function store(StaffEntryRequest $request, Doctor $doctor, QueueService $queue): RedirectResponse
    {
        $this->authorizeClinic($doctor);

        $entry = $queue->addStaffEntry($doctor, $request->user(), trim($request->string('name')), $request->phoneE164(), $request->channel(), $request->priorityReason());

        return to_route('entries.slip', $entry)->with('success', sprintf('Token %s issued to %s.', $entry->token_number, $entry->patient_name));
    }
}
