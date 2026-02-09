<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'min_users',
        'max_users',
        'max_services',
        'max_equipment',
        'max_projects',
        'price_per_user_per_month',
        'yearly_discount_percentage',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'min_users' => 'integer',
        'max_users' => 'integer',
        'max_services' => 'integer',
        'max_equipment' => 'integer',
        'max_projects' => 'integer',
        'price_per_user_per_month' => 'decimal:2',
        'yearly_discount_percentage' => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('min_users');
    }

    /**
     * Check if plan supports given number of users
     */
    public function supportsUsers(int $userCount): bool
    {
        if ($userCount < $this->min_users) {
            return false;
        }
        
        if ($this->max_users === null) {
            return true;
        }
        
        return $userCount <= $this->max_users;
    }

    /**
     * Get plan for user count
     */
    public static function getPlanForUserCount(int $userCount): ?self
    {
        return static::active()
            ->where('min_users', '<=', $userCount)
            ->where(function ($query) use ($userCount) {
                $query->whereNull('max_users')
                    ->orWhere('max_users', '>=', $userCount);
            })
            ->ordered()
            ->first();
    }
}

