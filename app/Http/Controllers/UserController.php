<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->get('search');
        $role = $request->get('role');
        $status = $request->get('status');
        
        if ($query) {
            $users = User::search($query, $role);
        } else {
            $users = $role ? User::role($role) : User::all();
        }
        
        if ($status === 'active') {
            $users = $users->filter(fn($user) => $user->isActive());
        } elseif ($status === 'inactive') {
            $users = $users->filter(fn($user) => !$user->isActive());
        } elseif ($status === 'verified') {
            $users = $users->filter(fn($user) => $user->isVerified());
        } elseif ($status === 'unverified') {
            $users = $users->filter(fn($user) => !$user->isVerified());
        }
        
        return view('users.index', compact('users', 'query', 'role', 'status'));
    }

    public function show(User $user)
    {
        $loads = $user->loads();
        $assignedLoads = $user->assignedLoads();
        $vehicles = $user->vehicles();
        $reviews = $user->reviews();
        $notifications = $user->notifications(10);
        
        return view('users.show', compact('user', 'loads', 'assignedLoads', 'vehicles', 'reviews', 'notifications'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'firstName' => ['required', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'phoneNumber' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'string', 'in:admin,shipper,driver,fleet_owner'],
            'company' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'isActive' => ['boolean'],
            'isVerified' => ['boolean'],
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
            'isActive' => $request->boolean('isActive', true),
            'isVerified' => $request->boolean('isVerified', false),
        ]);

        return redirect()->route('users.show', $user->getId())
            ->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'firstName' => ['required', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'phoneNumber' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'string', 'in:admin,shipper,driver,fleet_owner'],
            'company' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'isActive' => ['boolean'],
            'isVerified' => ['boolean'],
        ]);

        // Check if email already exists (excluding current user)
        $existingUser = User::findByEmail($request->email);
        if ($existingUser && $existingUser->getId() !== $user->getId()) {
            return back()->withErrors([
                'email' => 'A user with this email address already exists.'
            ])->withInput();
        }

        $updateData = [
            'firstName' => $request->firstName,
            'lastName' => $request->lastName,
            'email' => $request->email,
            'phoneNumber' => $request->phoneNumber,
            'role' => $request->role,
            'company' => $request->company,
            'isActive' => $request->boolean('isActive'),
            'isVerified' => $request->boolean('isVerified'),
        ];

        // Only update password if provided
        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($request->password);
        }

        $user->update($updateData);

        return redirect()->route('users.show', $user->getId())
            ->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        // Prevent deleting own account
        if ($user->getId() === Auth::id()) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'User deleted successfully.');
    }

    public function verify(User $user)
    {
        $user->verify();

        return back()->with('success', 'User verified successfully.');
    }

    public function activate(User $user)
    {
        $user->activate();

        return back()->with('success', 'User activated successfully.');
    }

    public function deactivate(User $user)
    {
        // Prevent deactivating own account
        if ($user->getId() === Auth::id()) {
            return back()->withErrors(['error' => 'You cannot deactivate your own account.']);
        }

        $user->deactivate();

        return back()->with('success', 'User deactivated successfully.');
    }

    public function profile()
    {
        $user = Auth::user();
        return view('users.profile', compact('user'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'firstName' => ['required', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'phoneNumber' => ['nullable', 'string', 'max:20'],
            'company' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'licenseNumber' => ['nullable', 'string', 'max:50'],
            'licenseExpiry' => ['nullable', 'date'],
            'experienceYears' => ['nullable', 'integer', 'min:0'],
            'specialCertifications' => ['nullable', 'array'],
            'operatingStates' => ['nullable', 'array'],
        ]);

        // Check if email already exists (excluding current user)
        $existingUser = User::findByEmail($request->email);
        if ($existingUser && $existingUser->getId() !== $user->getId()) {
            return back()->withErrors([
                'email' => 'A user with this email address already exists.'
            ])->withInput();
        }

        $user->update($request->only([
            'firstName', 'lastName', 'email', 'phoneNumber', 'company', 'address',
            'licenseNumber', 'licenseExpiry', 'experienceYears', 
            'specialCertifications', 'operatingStates'
        ]));

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->getAuthPassword())) {
            return back()->withErrors([
                'current_password' => 'The current password is incorrect.'
            ]);
        }

        $user->update([
            'password' => Hash::make($request->password)
        ]);

        return back()->with('success', 'Password updated successfully.');
    }
}   