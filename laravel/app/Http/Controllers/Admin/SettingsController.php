<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PriorityRule;
use App\Enums\RecallPlacement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClinicSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('admin/settings', [
            'clinic' => $request->user()->clinic->only([
                'name', 'address', 'phone', 'country', 'priority_rule', 'priority_after_n',
                'recall_placement', 'prefer_checked_in', 'wait_range_buffer_percent',
            ]),
            'options' => [
                'priority_rules' => $this->options(PriorityRule::cases()),
                'recall_placements' => $this->options(RecallPlacement::cases()),
            ],
        ]);
    }

    public function update(ClinicSettingsRequest $request): RedirectResponse
    {
        $request->user()->clinic->update($request->validated());

        return to_route('admin.settings')->with('success', 'Clinic settings saved.');
    }

    /**
     * @param  list<\BackedEnum>  $cases
     * @return list<array{value: string, label: string}>
     */
    private function options(array $cases): array
    {
        return array_map(fn ($case) => ['value' => $case->value, 'label' => $case->label()], $cases);
    }
}
