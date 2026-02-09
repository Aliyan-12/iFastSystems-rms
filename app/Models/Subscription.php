<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Subscription extends Model
{
    protected $fillable = [
        'company_id',
        'subscription_plan_id',
        'billing_period',
        'user_count',
        'amount',
        'status',
        'starts_at',
        'ends_at',
        'next_billing_date',
        'auto_renew',
        'revolut_order_id',
        'notes',
    ];

    protected $casts = [
        'user_count' => 'integer',
        'amount' => 'decimal:2',
        'starts_at' => 'date',
        'ends_at' => 'date',
        'next_billing_date' => 'date',
        'auto_renew' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Check if subscription is active
     */
    public function isActive(): bool
    {
        return $this->status === 'active' 
            && ($this->ends_at === null || $this->ends_at->isFuture());
    }

    /**
     * Check if subscription is expired
     */
    public function isExpired(): bool
    {
        return $this->ends_at !== null && $this->ends_at->isPast();
    }

    /**
     * Calculate next billing date
     */
    public function calculateNextBillingDate(): Carbon
    {
        $start = $this->starts_at ?? now();
        $months = $this->billing_period === 'yearly' ? 12 : 1;
        return $start->copy()->addMonths($months);
    }

    /**
     * Calculate amount based on user count and plan
     */
    public function calculateAmount(): float
    {
        $pricePerUser = $this->plan->price_per_user_per_month;
        $months = $this->billing_period === 'yearly' ? 12 : 1;
        $baseAmount = $this->user_count * $pricePerUser * $months;
        
        // Apply yearly discount if billing period is yearly and discount is set
        if ($this->billing_period === 'yearly' && $this->plan->yearly_discount_percentage) {
            $discount = $baseAmount * ($this->plan->yearly_discount_percentage / 100);
            $baseAmount = $baseAmount - $discount;
        }
        
        return $baseAmount;
    }

    /**
     * Get active subscription for company
     */
    public static function getActiveForCompany(int $companyId): ?self
    {
        return static::where('company_id', $companyId)
            ->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            })
            ->latest()
            ->first();
    }
}

