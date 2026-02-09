<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResourceAllocation extends Model
{
    //

     protected $fillable = [
        'project_id',
        'user_id',
        'service_id',
        'booking_type',
        'allocated_hours',
        'start_date',
        'end_date',
        'cost_per_hour',
        'total_cost',
    ];

    // Relations
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
