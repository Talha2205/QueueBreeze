<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Clinic;
use App\Models\User;
use App\Support\Phone;
use App\Support\RegistrationLimit;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Show the registration page.
     */
    public function create(): Response
    {
        return Inertia::render('auth/register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        if (RegistrationLimit::signupFull()) {
            throw ValidationException::withMessages(['clinic_name' => RegistrationLimit::MESSAGE]);
        }

        $request->validate([
            'clinic_name' => 'required|string|max:120',
            'country' => ['required', Rule::in(Phone::regions())],
            'name' => 'required|string|max:120',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($request): User {
            $clinic = Clinic::create([
                'name' => $request->clinic_name,
                'slug' => Clinic::uniqueSlug($request->clinic_name),
                'country' => $request->country,
            ]);

            return User::create([
                'clinic_id' => $clinic->id,
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => UserRole::ADMIN,
            ]);
        });

        event(new Registered($user));

        Auth::login($user);

        return to_route('dashboard');
    }
}
