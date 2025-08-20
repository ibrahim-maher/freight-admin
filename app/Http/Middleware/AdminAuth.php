<?php

// app/Http/Middleware/AdminAuth.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        
        if (!$user->isAdmin()) {
            abort(403, 'Access denied. Admin privileges required.');
        }

        if (!$user->isActive()) {
            Auth::logout();
            return redirect()->route('login')
                ->withErrors(['message' => 'Your account has been deactivated.']);
        }

        return $next($request);
    }
}