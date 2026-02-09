<?php

namespace App\Notifications;

use App\Models\AuditLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\DatabaseMessage;
use Illuminate\Notifications\Notification;

class AuditLogNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $audit;

    public function __construct(AuditLog $audit)
    {
        $this->audit = $audit;
    }

    public function via($notifiable)
    {
        return ['database']; // database notifications
    }

    public function toDatabase($notifiable)
    {
        $user = $this->audit->user?->name ?? 'Unknown';
        $model = class_basename($this->audit->model_type);
        $companyId = $this->audit->user ? $this->audit->user->company_id : null;

        return [
            'message' => "{$user} {$this->audit->action} a {$model}",
            'audit_id' => $this->audit->id,
            'model_id' => $this->audit->model_id,
            'action' => $this->audit->action,
            'company_id' => $companyId,
        ];
    }
}
