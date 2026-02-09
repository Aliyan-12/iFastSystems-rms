<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SubscriptionPlanController extends Controller
{
    /**
     * Display a listing of subscription plans (Super Admin only)
     */
    public function index()
    {
        if (!Auth::user()->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        $plans = SubscriptionPlan::ordered()->get();
        return view('subscriptions.plans.index', compact('plans'));
    }

    /**
     * Show the form for creating a new plan
     */
    public function create()
    {
        if (!Auth::user()->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        return view('subscriptions.plans.create');
    }

    /**
     * Store a newly created plan
     */
    public function store(Request $request)
    {
        if (!Auth::user()->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:subscription_plans,slug',
            'description' => 'nullable|string',
            'min_users' => 'required|integer|min:0',
            'max_users' => 'nullable|integer|min:0',
            // 'max_services' => 'nullable|integer|min:0', // Commented out for now
            // 'max_equipment' => 'nullable|integer|min:0', // Commented out for now
            // 'max_projects' => 'nullable|integer|min:0', // Commented out for now
            'yearly_discount_percentage' => 'nullable|numeric|min:0|max:100',
            'is_active' => 'boolean',
        ]);
        $validated['is_active'] = $request->has('is_active') ? 1 : 0;
        // Auto-set max_users based on plan type (slug)
        $maxUsersMap = [
            'small' => 100,
            'medium' => 250,
            'corporate' => 500,
        ];
        
        if (isset($maxUsersMap[$validated['slug']])) {
            $validated['max_users'] = $maxUsersMap[$validated['slug']];
        }
        
        // Set default values for fields managed separately
        $validated['price_per_user_per_month'] = \App\Models\SubscriptionSetting::get('price_per_user_per_month', 1.00);
        
        // Set default values for commented out fields
        $validated['max_services'] = null;
        $validated['max_equipment'] = null;
        $validated['max_projects'] = null;
        
        // Auto-calculate sort_order based on existing plans
        $maxSortOrder = SubscriptionPlan::max('sort_order') ?? 0;
        $validated['sort_order'] = $maxSortOrder + 1;

        SubscriptionPlan::create($validated);

        return redirect()->route('subscription-plans.index')
            ->with('success', 'Subscription plan created successfully.');
    }

    /**
     * Show the form for editing a plan
     */
    public function edit(SubscriptionPlan $subscriptionPlan)
    {
        if (!Auth::user()->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        return view('subscriptions.plans.edit', compact('subscriptionPlan'));
    }

    /**
     * Update a plan
     */
    public function update(Request $request, SubscriptionPlan $subscriptionPlan)
    {
        
        if (!Auth::user()->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:subscription_plans,slug,' . $subscriptionPlan->id,
            'description' => 'nullable|string',
            'min_users' => 'required|integer|min:0',
            'max_users' => 'nullable|integer|min:0',
            // 'max_services' => 'nullable|integer|min:0', // Commented out for now
            // 'max_equipment' => 'nullable|integer|min:0', // Commented out for now
            // 'max_projects' => 'nullable|integer|min:0', // Commented out for now
            'yearly_discount_percentage' => 'nullable|numeric|min:0|max:100',
            'is_active' => 'boolean',
        ]);
        $validated['is_active'] = $request->has('is_active') ? 1 : 0;
        // Auto-set max_users based on plan type (slug) if not provided
        $maxUsersMap = [
            'small' => 100,
            'medium' => 250,
            'corporate' => 500,
        ];
        
        if (isset($maxUsersMap[$validated['slug']]) && empty($validated['max_users'])) {
            $validated['max_users'] = $maxUsersMap[$validated['slug']];
        }
        
        // Set default values for commented out fields
        $validated['max_services'] = null;
        $validated['max_equipment'] = null;
        $validated['max_projects'] = null;

        // Keep existing price_per_user_per_month and sort_order if not provided
        if (!isset($validated['price_per_user_per_month'])) {
            $validated['price_per_user_per_month'] = $subscriptionPlan->price_per_user_per_month;
        }
        if (!isset($validated['sort_order'])) {
            $validated['sort_order'] = $subscriptionPlan->sort_order;
        }

        $subscriptionPlan->update($validated);

        return redirect()->route('subscription-plans.index')
            ->with('success', 'Subscription plan updated successfully.');
    }

    /**
     * Delete a plan
     */
    public function destroy(SubscriptionPlan $subscriptionPlan)
    {
        if (!Auth::user()->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        // Check if plan has active subscriptions
        if ($subscriptionPlan->subscriptions()->where('status', 'active')->exists()) {
            return redirect()->route('subscription-plans.index')
                ->with('error', 'Cannot delete plan with active subscriptions.');
        }

        $subscriptionPlan->delete();

        return redirect()->route('subscription-plans.index')
            ->with('success', 'Subscription plan deleted successfully.');
    }
}

