<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TimeLog extends Model
{
    //

     protected $fillable = [
        'allocation_id',
        'user_id',
        'date',
        'start_time',
        'end_time',
        'actual_hours',
    ];

    // Relations
    public function allocation()
    {
        return $this->belongsTo(ResourceAllocation::class, 'allocation_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
