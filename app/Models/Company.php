<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    //
    protected $fillable = ['name', 'country', 'logo','is_active', 'parent_company_id'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Get the owner company (for partner companies)
     */
    public function ownerCompany()
    {
        return $this->belongsTo(Company::class, 'parent_company_id');
    }

    /**
     * Get partner companies (companies that have this company as parent)
     */
    public function partnerCompanies()
    {
        return $this->hasMany(Company::class, 'parent_company_id');
    }

    /**
     * Check if this is a partner company
     */
    public function isPartnerCompany(): bool
    {
        return $this->parent_company_id !== null;
    }

    /**
     * Get the main company (owner company for partners, or self for main companies)
     */
    public function getMainCompany(): Company
    {
        if ($this->isPartnerCompany() && $this->ownerCompany) {
            return $this->ownerCompany;
        }
        return $this;
    }

    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class)->where('status', 'active')
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            });
    }

    /**
     * Get current active subscription
     * For partner companies, returns the owner company's subscription
     */
    public function getCurrentSubscription(): ?Subscription
    {
        // If this is a partner company, use owner company's subscription
        if ($this->isPartnerCompany()) {
            // Load owner company relationship if not already loaded
            if (!$this->relationLoaded('ownerCompany')) {
                $this->load('ownerCompany');
            }
            
            if ($this->ownerCompany && $this->parent_company_id) {
                return Subscription::getActiveForCompany($this->parent_company_id);
            }
        }
        
        return Subscription::getActiveForCompany($this->id);
    }

    /**
     * Check if company can add more services
     */
    public function canAddService(): bool
    {
        $subscription = $this->getCurrentSubscription();
        if (!$subscription) {
            return false;
        }

        $plan = $subscription->plan;
        if ($plan->max_services === null) {
            return true;
        }

        $currentCount = Service::where('company_id', $this->id)->count();
        return $currentCount < $plan->max_services;
    }

    /**
     * Check if company can add more equipment
     */
    public function canAddEquipment(): bool
    {
        $subscription = $this->getCurrentSubscription();
        if (!$subscription) {
            return false;
        }

        $plan = $subscription->plan;
        if ($plan->max_equipment === null) {
            return true;
        }

        $currentCount = Equipment::where('company_id', $this->id)->count();
        return $currentCount < $plan->max_equipment;
    }

    /**
     * Check if company can add more projects
     */
    public function canAddProject(): bool
    {
        $subscription = $this->getCurrentSubscription();
        if (!$subscription) {
            return false;
        }

        $plan = $subscription->plan;
        if ($plan->max_projects === null) {
            return true;
        }

        $currentCount = $this->projects()->count();
        return $currentCount < $plan->max_projects;
    }

    /**
     * Check if company can add more users
     * Counts all users: company users, partners, partners' staff, and customers
     * For partner companies, checks owner company's total user count
     */
    public function canAddUser(): bool
    {
        $subscription = $this->getCurrentSubscription();
        if (!$subscription) {
            return false;
        }

        $plan = $subscription->plan;
        if ($plan->max_users === null) {
            return true;
        }

        // For partner companies, use owner company's total user count
        // For main companies, use their own total user count
        $mainCompany = $this->getMainCompany();
        $currentCount = $mainCompany->getTotalUserCount();
        
        return $currentCount < $plan->max_users;
    }

    /**
     * Get total user count including:
     * - Company direct users (all users with company_id = this company)
     * - Partner companies' users (all users belonging to partner companies owned by this company)
     * - Customers (users with role='client' and company_id = this company)
     * 
     * Note: Company users count already includes customers, so we don't double count.
     * We just need to add partner companies' users.
     */
    public function getTotalUserCount(): int
    {
        // 1. Company direct users (includes all users with company_id = this company)
        // This already includes customers, staff, admins, etc.
        $companyUsers = $this->users()->count();

        // 2. Get all partner companies owned by this company
        $partnerCompanyIds = $this->partnerCompanies()->pluck('id')->toArray();

        // 3. Count all users belonging to partner companies (includes partners + their staff)
        $partnerRelatedUsersCount = 0;
        if (!empty($partnerCompanyIds)) {
            $partnerRelatedUsersCount = User::whereIn('company_id', $partnerCompanyIds)->count();
        }

        // Total count: company users + all partner-related users (partners + their staff)
        return $companyUsers + $partnerRelatedUsersCount;
    }

    /**
     * Check if company has active subscription
     */
    public function hasActiveSubscription(): bool
    {
        return $this->getCurrentSubscription() !== null;
    }

    /**
     * Get subscription limits
     */
    public function getSubscriptionLimits(): array
    {
        $subscription = $this->getCurrentSubscription();
        if (!$subscription) {
            return [
                'max_services' => 0,
                'max_equipment' => 0,
                'max_projects' => 0,
                'max_users' => 0,
            ];
        }

        $plan = $subscription->plan;
        return [
            'max_services' => $plan->max_services,
            'max_equipment' => $plan->max_equipment,
            'max_projects' => $plan->max_projects,
            'max_users' => $plan->max_users,
        ];
    }

    /**
     * Get current usage counts
     */
    public function getUsageCounts(): array
    {
        return [
            'services' => Service::where('company_id', $this->id)->count(),
            'equipment' => Equipment::where('company_id', $this->id)->count(),
            'projects' => $this->projects()->count(),
            'users' => $this->getTotalUserCount(), // Use total count including partners and their staff
        ];
    }
}
