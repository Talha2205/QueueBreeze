<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Concerns\ScopesToClinic;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StaffRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    use ScopesToClinic;

    private const FIELDS = ['id', 'name', 'email', 'role', 'is_active'];

    public function index(Request $request): Response
    {
        return Inertia::render('admin/staff/index', [
            'members' => User::where('clinic_id', $request->user()->clinic_id)->orderBy('name')->get(self::FIELDS),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/staff/form', ['member' => null]);
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        $member = User::create($this->attributes($request) + ['clinic_id' => $request->user()->clinic_id]);

        return to_route('admin.staff.index')->with('success', "{$member->name} saved.");
    }

    public function edit(User $member): Response
    {
        $this->authorizeClinic($member);

        return Inertia::render('admin/staff/form', ['member' => $member->only(self::FIELDS)]);
    }

    public function update(StaffRequest $request, User $member): RedirectResponse
    {
        $this->authorizeClinic($member);

        $attributes = $this->attributes($request);
        if ($member->is($request->user()) && (UserRole::ADMIN !== $attributes['role'] || ! $attributes['is_active'])) {
            return back()->with('error', 'You cannot remove your own admin access or deactivate yourself.');
        }

        $member->update($attributes);

        return to_route('admin.staff.index')->with('success', "{$member->name} saved.");
    }

    /** @return array<string, mixed> */
    private function attributes(StaffRequest $request): array
    {
        $attributes = [
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'role' => UserRole::from($request->input('role')),
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->filled('password')) {
            $attributes['password'] = $request->input('password');
        }

        return $attributes;
    }
}
