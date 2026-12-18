<?php

namespace App\Http\Controllers\Auth;

use App\Enums\DonorType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\Level;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $role = $request->input('role', UserRole::Recipient->value);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['sometimes', Rule::in([
                UserRole::Donor->value,
                UserRole::Recipient->value,
                UserRole::Volunteer->value,
                UserRole::Ngo->value,
            ])],
            'donor_type' => $role === UserRole::Donor->value
                ? ['required', Rule::in(DonorType::values())]
                : ['nullable'],
            // F-16: Donors must accept the food safety disclaimer at registration
            'legal_disclaimer_accepted' => $role === UserRole::Donor->value
                ? ['required', 'accepted']
                : ['nullable'],
            'organization_name' => $role === UserRole::Ngo->value
                ? ['required', 'string', 'max:255']
                : ['nullable', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'ngo_opt_in' => ['sometimes', 'boolean'],
        ]);

        $starterLevel = Level::query()->orderBy('min_points')->first();

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'phone' => $validated['phone'] ?? null,
            'role' => $role,
            'donor_type' => $role === UserRole::Donor->value ? ($validated['donor_type'] ?? DonorType::Household->value) : null,
            'status' => UserStatus::Active,
            'legal_disclaimer_accepted' => (bool) ($validated['legal_disclaimer_accepted'] ?? false),
            'organization_name' => $role === UserRole::Ngo->value ? ($validated['organization_name'] ?? null) : null,
            'registration_number' => $role === UserRole::Ngo->value ? ($validated['registration_number'] ?? null) : null,
            'ngo_opt_in' => $role === UserRole::Donor->value ? (bool) ($validated['ngo_opt_in'] ?? false) : false,
            'level_id' => $starterLevel?->id,
            'last_ip' => $request->ip(),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
