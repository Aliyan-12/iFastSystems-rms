<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionSetting;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SubscriptionSettingController extends Controller
{
    /**
     * Display subscription settings (Super Admin only)
     */
    public function index()
    {
        if (!Auth::user()->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        $settings = SubscriptionSetting::all()->keyBy('key');
        return view('subscriptions.settings.index', compact('settings'));
    }

    /**
     * Update subscription settings
     */
    public function update(Request $request)
    {
        if (!Auth::user()->hasRole('super-admin')) {
            abort(403, 'Unauthorized access');
        }

        $validated = $request->validate([
            'price_per_user_per_month' => 'required|numeric|min:0',
        ]);

        $newPrice = $validated['price_per_user_per_month'];

        // Update the setting
        SubscriptionSetting::set(
            'price_per_user_per_month',
            $newPrice,
            'decimal',
            'Price per user per month in USD'
        );

        // Update all subscription plans with the new price
        SubscriptionPlan::query()->update([
            'price_per_user_per_month' => $newPrice
        ]);

        return redirect()->route('subscription-settings.index')
            ->with('success', 'Settings updated successfully. All subscription plans have been updated with the new price.');
    }
}

