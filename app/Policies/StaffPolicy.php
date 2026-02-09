<?php

namespace App\Policies;

use App\Models\Staff;
use App\Models\User;

class StaffPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true; // Allow all authenticated users to view staff list
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Staff $staff): bool
    {
        return $staff->company_id === $user->company_id || $user->company_id === null;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true; // Allow all authenticated users to create staff
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Staff $staff): bool
    {
        return $staff->company_id === $user->company_id || $user->company_id === null;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Staff $staff): bool
    {
        // Prevent users from deleting themselves
        if ($user->id === $staff->id) {
            return false;
        }
        
        return $staff->company_id === $user->company_id || $user->company_id === null;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Staff $staff): bool
    {
        return $staff->company_id === $user->company_id || $user->company_id === null;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Staff $staff): bool
    {
        // Prevent users from deleting themselves
        if ($user->id === $staff->id) {
            return false;
        }
        
        return $staff->company_id === $user->company_id || $user->company_id === null;
    }
}
