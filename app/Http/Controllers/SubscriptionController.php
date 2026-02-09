<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionSetting;
use App\Models\User;
use App\Notifications\SubscriptionNotification;
use App\Services\RevolutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class SubscriptionController extends Controller
{
    protected $revolutService;

    public function __construct(RevolutService $revolutService)
    {
        $this->revolutService = $revolutService;
    }

    /**
     * Display subscription management page
     */
    public function index()
    {
        $user = Auth::user();
        $company = $user->company;

        if (!$company) {
            return redirect()->route('dashboard')
                ->with('error', 'No company associated with your account.');
        }

        // Partner companies cannot manage subscriptions - they use owner company's subscription
        if ($company->isPartnerCompany()) {
            return redirect()->route('dashboard')
                ->with('info', 'Partner companies use the owner company\'s subscription plan.');
        }

        $activeSubscription = Subscription::getActiveForCompany($company->id);
        $plans = SubscriptionPlan::active()->ordered()->get();
        $userCount = $company->users()->count();
        $pricePerUser = SubscriptionSetting::get('price_per_user_per_month', 1.00);

        return view('subscriptions.index', compact(
            'activeSubscription',
            'plans',
            'userCount',
            'pricePerUser',
            'company'
        ));
    }

    /**
     * Show subscription details
     */
    public function show(Subscription $subscription)
    {
        $user = Auth::user();
        
        // Check if user has access to this subscription
        if ($user->hasRole('super-admin') || $user->company_id === $subscription->company_id) {
            $subscription->load(['plan', 'payments', 'company']);
            return view('subscriptions.show', compact('subscription'));
        }

        abort(403, 'Unauthorized access');
    }

    /**
     * Create a new subscription
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $company = $user->company;

        if (!$company) {
            return redirect()->back()->with('error', 'No company associated with your account.');
        }

        // Partner companies cannot create subscriptions - they use owner company's subscription
        if ($company->isPartnerCompany()) {
            return redirect()->back()
                ->with('error', 'Partner companies cannot create subscriptions. They use the owner company\'s subscription plan.');
        }

        $validated = $request->validate([
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'billing_period' => 'required|in:monthly,yearly',
            'user_count' => 'required|integer|min:1',
        ]);

        $plan = SubscriptionPlan::findOrFail($validated['subscription_plan_id']);

        // Check if plan supports user count
        if (!$plan->supportsUsers($validated['user_count'])) {
            return redirect()->back()
                ->with('error', "This plan doesn't support {$validated['user_count']} users.");
        }

        // Check if company already has an active subscription
        $activeSubscription = Subscription::getActiveForCompany($company->id);
        if ($activeSubscription) {
            return redirect()->back()
                ->with('error', 'You already have an active subscription. Please cancel it first.');
        }
        // TEMP: Bypass Revolut payment flow. Directly activate subscription.
        // In future, this can be switched back to paid flow using Revolut.

        DB::beginTransaction();
        try {
            // Create active subscription without payment
            $subscription = Subscription::create([
                'company_id' => $company->id,
                'subscription_plan_id' => $plan->id,
                'billing_period' => $validated['billing_period'],
                'user_count' => $validated['user_count'],
                'amount' => 0, // Will be calculated
                'status' => 'active',
                'starts_at' => now(),
                'auto_renew' => true,
            ]);

            // Calculate amount and billing dates
            $subscription->amount = $subscription->calculateAmount();
            $nextBilling = $subscription->calculateNextBillingDate();
            $subscription->ends_at = $nextBilling;
            $subscription->next_billing_date = $nextBilling;
            $subscription->save();

            DB::commit();

            // Send notification to company admins
            try {
                $companyAdmins = User::where('company_id', $company->id)
                    ->whereHas('roles', function($query) {
                        $query->whereIn('name', ['admin', 'super-admin']);
                    })
                    ->get();

                if ($companyAdmins->count() > 0) {
                    $notification = new SubscriptionNotification(
                        'subscription_activated',
                        'Subscription Activated',
                        "Your subscription to '{$plan->name}' plan has been activated successfully. Amount: $" . number_format($subscription->amount, 2) . " per month.",
                        $subscription,
                        route('subscriptions.show', $subscription),
                        'mdi:check-circle',
                        'success'
                    );
                    Notification::send($companyAdmins, $notification);
                }
            } catch (\Exception $e) {
                \Log::error('Failed to send subscription activation notification: ' . $e->getMessage());
            }

            return redirect()
                ->route('subscriptions.index')
                ->with('success', 'Subscription activated successfully (payment flow temporarily disabled).');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create subscription: ' . $e->getMessage());
        }
    }

    /**
     * Show payment page
     */
    public function payment(Subscription $subscription)
    {
        $user = Auth::user();
        
        if ($user->company_id !== $subscription->company_id && !$user->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        $payment = $subscription->payments()->latest()->first();
        $paymentLink = session('payment_link');

        return view('subscriptions.payment', compact('subscription', 'payment', 'paymentLink'));
    }

    /**
     * Cancel subscription
     */
    public function cancel(Subscription $subscription)
    {
        $user = Auth::user();
        
        if ($user->company_id !== $subscription->company_id && !$user->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        if ($subscription->status !== 'active') {
            return redirect()->back()->with('error', 'Only active subscriptions can be cancelled.');
        }

        $subscription->update([
            'status' => 'cancelled',
            'auto_renew' => false,
        ]);

        // Send notification to company admins
        try {
            $companyAdmins = User::where('company_id', $subscription->company_id)
                ->whereHas('roles', function($query) {
                    $query->whereIn('name', ['admin', 'super-admin']);
                })
                ->get();

            if ($companyAdmins->count() > 0) {
                $notification = new SubscriptionNotification(
                    'subscription_cancelled',
                    'Subscription Cancelled',
                    "Your subscription to '{$subscription->plan->name}' plan has been cancelled.",
                    $subscription,
                    route('subscriptions.show', $subscription),
                    'mdi:alert-circle',
                    'warning'
                );
                Notification::send($companyAdmins, $notification);
            }
        } catch (\Exception $e) {
            \Log::error('Failed to send subscription cancellation notification: ' . $e->getMessage());
        }

        return redirect()->route('subscriptions.index')
            ->with('success', 'Subscription cancelled successfully.');
    }
}

