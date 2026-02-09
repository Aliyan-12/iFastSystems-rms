<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireActiveSubscription
{
    /**
     * Handle an incoming request.
     * 
     * Blocks access if company doesn't have an active subscription.
     * Super Admin and subscription-related routes are always allowed.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        
        // Allow Super Admin to access everything
        if ($user && $user->hasRole('super-admin')) {
            return $next($request);
        }
        
        // Allow access to subscription and payment routes
        if ($request->routeIs('subscriptions.*') || 
            $request->routeIs('payments.*') ||
            $request->routeIs('dashboard') ||
            $request->routeIs('profile.*')) {
            return $next($request);
        }
        
        // Check if user has a company
        if (!$user || !$user->company) {
            return redirect()->route('subscriptions.index')
                ->with('error', 'You need an active subscription to access this feature.');
        }
        
        // Check if company has active subscription
        $hasActiveSubscription = $user->company->hasActiveSubscription();
        
        if (!$hasActiveSubscription) {
            return redirect()->route('subscriptions.index')
                ->with('error', 'You need an active subscription to access this feature. Please subscribe to a plan.');
        }
        
        return $next($request);
    }
}

