<?php

namespace App\Policies;

use App\Models\EmailSetting;
use App\Models\User;

class EmailSettingPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true; // Allow all authenticated users to view email settings
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, EmailSetting $emailSetting): bool
    {
        return $emailSetting->company_id === $user->company_id || $user->company_id === null;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true; // Allow all authenticated users to create email settings
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, EmailSetting $emailSetting): bool
    {
        return $emailSetting->company_id === $user->company_id || $user->company_id === null;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, EmailSetting $emailSetting): bool
    {
        return $emailSetting->company_id === $user->company_id || $user->company_id === null;
    }
}
