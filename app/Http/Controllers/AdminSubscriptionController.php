<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminSubscriptionController extends Controller
{
    /**
     * List all company subscriptions (Super Admin only)
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        if (!$user->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        $query = Subscription::with(['company', 'plan'])
            ->orderByDesc('created_at');

        // Optional filters
        if ($request->filled('company')) {
            $companySearch = $request->input('company');
            $query->whereHas('company', function ($q) use ($companySearch) {
                $q->where('name', 'like', "%{$companySearch}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $subscriptions = $query->paginate(10);

        return view('subscriptions.admin.index', compact('subscriptions'));
    }

    /**
     * Show single subscription details (reusing existing view)
     */
    public function show(Subscription $subscription)
    {
        $user = Auth::user();

        if (!$user->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        $subscription->load(['plan', 'payments', 'company']);

        // Reuse existing view
        return view('subscriptions.show', compact('subscription'));
    }
}


