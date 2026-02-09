<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use App\Notifications\AuditLogNotification;
use Illuminate\Support\Facades\Notification;

class AuditLogObserver
{
    public function created(Model $model)
    {
        $this->logActivity($model, 'created');
    }

    public function updated(Model $model)
    {
        $this->logActivity($model, 'updated', $model->getOriginal(), $model->getChanges());
    }

    public function deleted(Model $model)
    {
        $this->logActivity($model, 'deleted', $model->getOriginal());
    }

    protected function logActivity(Model $model, string $action, $oldValues = null, $newValues = null)
    {
        AuditLog::create([
            'user_id'     => auth()->id(),
            'model_type'  => get_class($model),
            'model_id'    => $model->id,
            'action'      => $action,
            'old_values'  => $oldValues ? json_encode($oldValues) : null,
            'new_values'  => $newValues ? json_encode($newValues) : null,
        ]);

           if ($user) {
            // Super Admins ko har audit log ka notification milega
            $superAdmins = User::where('role', 'super_admin')->get();

            // Normal users sirf apni company ke logs dekhen
            $companyUsers = User::where('company_id', $user->company_id)
                ->where('role', '!=', 'super_admin')
                ->get();

            Notification::send($superAdmins->merge($companyUsers), new AuditLogNotification($audit));
        }
    }
}
