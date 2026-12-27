<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Models\QueueEntry;
use App\Services\Queue\DailyReportBuilder;
use App\Services\Queue\QueueDateProvider;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function __invoke(Request $request, DailyReportBuilder $reports, QueueDateProvider $dates): Response
    {
        $clinicId = $request->user()->clinic_id;
        $date = $this->requestedDate((string) $request->query('date')) ?? $dates->today();

        $entries = QueueEntry::with('doctor:id,name')
            ->where('clinic_id', $clinicId)
            ->where('queue_date', $date->toDateString())
            ->orderBy('id')
            ->get();

        $byDoctor = $entries->groupBy('doctor_id')->map(fn ($group) => [
            'doctor_name' => $group->first()->doctor->name,
            'summary' => $reports->summarize($group),
        ])->values();

        $notifications = [];
        NotificationLog::where('clinic_id', $clinicId)
            ->whereDate('created_at', $date->toDateString())
            ->selectRaw('channel, status, count(*) as total')
            ->groupBy('channel', 'status')
            ->get()
            ->each(function (NotificationLog $row) use (&$notifications): void {
                $notifications[$row->channel->value][$row->status->value] = (int) $row->getAttribute('total');
            });

        return Inertia::render('admin/reports', [
            'date' => $date->toDateString(),
            'summary' => $reports->summarize($entries),
            'byDoctor' => $byDoctor,
            'byHour' => $reports->byHour($entries),
            'notifications' => (object) $notifications,
        ]);
    }

    private function requestedDate(string $value): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value, config('app.timezone'));

        return $date === false ? null : $date;
    }
}
