<?php
// app/Http/Middleware/CheckUserStatus.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckUserStatus
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();
            
            if (!$user->isActive()) {
                Auth::logout();
                return redirect()->route('login')
                    ->withErrors(['message' => 'Your account has been deactivated. Please contact support.']);
            }
        }

        return $next($request);
    }
}