<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'model_type',
        'model_id',
        'action',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    // Relationship with User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Custom Accessor for description
    public function getDescriptionAttribute()
    {
        $userName = $this->user ? $this->user->name : 'System';
        $modelName = class_basename($this->model_type);

        return "{$userName} ne {$modelName} {$this->action} kiya (ID: {$this->model_id})";
    }
}
