<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSubscriptionLimits
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $type): Response
    {
        $user = $request->user();
        
        if (!$user || !$user->company) {
            return $next($request);
        }

        $company = $user->company;
        $subscription = $company->getCurrentSubscription();

        if (!$subscription) {
            return redirect()->route('subscriptions.index')
                ->with('error', 'You need an active subscription to perform this action.');
        }

        $plan = $subscription->plan;
        $canProceed = false;

        switch ($type) {
            case 'service':
                $canProceed = $company->canAddService();
                break;
            case 'equipment':
                $canProceed = $company->canAddEquipment();
                break;
            case 'project':
                $canProceed = $company->canAddProject();
                break;
        }

        if (!$canProceed) {
            $limit = match ($type) {
                'service' => $plan->max_services ?? 'unlimited',
                'equipment' => $plan->max_equipment ?? 'unlimited',
                'project' => $plan->max_projects ?? 'unlimited',
            };

            return redirect()->back()
                ->with('error', "You have reached the limit for {$type}s ({$limit}). Please upgrade your subscription.");
        }

        return $next($request);
    }
}

