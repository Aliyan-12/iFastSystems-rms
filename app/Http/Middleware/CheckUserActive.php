<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckUserActive
{
    /**
     * Handle an incoming request.
     * 
     * Blocks access if user or their company is deactivated.
     * Super Admin is always allowed.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Allow access to logout and login routes
        if ($request->routeIs('logout') || $request->routeIs('index') || $request->routeIs('login') || $request->routeIs('register') || $request->routeIs('signup')) {
            return $next($request);
        }
        
        $user = $request->user();
        
        // Only check if user is authenticated
        if (!$user) {
            return $next($request);
        }
        
        // Allow Super Admin to access everything
        if ($user->hasRole('super-admin')) {
            return $next($request);
        }
        
        $type = strtolower($user->type ?? 'individual');
        $isActive = false;
        
        if ($type === 'individual') {
            $isActive = $user->is_active ?? false;
        } else {
            // For company/partner, check company's is_active
            $isActive = $user->company && ($user->company->is_active ?? false);
        }
        
        if (!$isActive) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            
            return redirect()->route('index')->withErrors([
                'email' => 'Your account has been deactivated. Please contact administrator.',
            ]);
        }
        
        return $next($request);
    }
}
