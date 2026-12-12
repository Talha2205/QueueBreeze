<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ScopesToClinic;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DoctorRequest;
use App\Models\Doctor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DoctorController extends Controller
{
    use ScopesToClinic;

    private const FIELDS = ['id', 'name', 'specialty', 'token_prefix', 'avg_consultation_minutes', 'is_available_today', 'is_active'];

    public function index(Request $request): Response
    {
        return Inertia::render('admin/doctors/index', [
            'doctors' => Doctor::where('clinic_id', $request->user()->clinic_id)
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(self::FIELDS),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/doctors/form', ['doctor' => null]);
    }

    public function store(DoctorRequest $request): RedirectResponse
    {
        $doctor = Doctor::create($request->validated() + ['clinic_id' => $request->user()->clinic_id]);

        return to_route('admin.doctors.index')->with('success', "{$doctor->name} saved.");
    }

    public function edit(Doctor $doctor): Response
    {
        $this->authorizeClinic($doctor);

        return Inertia::render('admin/doctors/form', ['doctor' => $doctor->only(self::FIELDS)]);
    }

    public function update(DoctorRequest $request, Doctor $doctor): RedirectResponse
    {
        $this->authorizeClinic($doctor);

        $doctor->update($request->validated());

        return to_route('admin.doctors.index')->with('success', "{$doctor->name} saved.");
    }
}
