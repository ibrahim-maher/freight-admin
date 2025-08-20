<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'firstName' => ['required', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'phoneNumber' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'string', 'in:shipper,driver,fleet_owner'],
            'company' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Check if email already exists
        $existingUser = User::findByEmail($request->email);
        if ($existingUser) {
            return back()->withErrors([
                'email' => 'A user with this email address already exists.'
            ])->withInput();
        }

        $user = User::create([
            'firstName' => $request->firstName,
            'lastName' => $request->lastName,
            'email' => $request->email,
            'phoneNumber' => $request->phoneNumber,
            'role' => $request->role,
            'company' => $request->company,
            'password' => $request->password,
            'isActive' => true,
            'isVerified' => false, // Will need email verification
        ]);

        event(new Registered($user));

        Auth::login($user);

        // Update last login
        $user->updateLastLogin($request->ip());

        // Redirect based on role
        return $this->redirectBasedOnRole($user);
    }

    /**
     * Redirect user based on their role
     */
    protected function redirectBasedOnRole($user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        } elseif ($user->isShipper()) {
            return redirect()->route('shipper.dashboard');
        } elseif ($user->isDriver()) {
            return redirect()->route('driver.dashboard');
        } elseif ($user->isFleetOwner()) {
            return redirect()->route('fleet.dashboard');
        }

        return redirect()->route('dashboard');
    }
}