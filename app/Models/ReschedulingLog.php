<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReschedulingLog extends Model
{
    //

    protected $fillable = [
        'resource_allocation_id',
        'reason',
        'old_start',
        'old_end',
        'new_start',
        'new_end',
        'updated_by',
    ];

    // Relations
    public function allocation()
    {
        return $this->belongsTo(ResourceAllocation::class, 'resource_allocation_id');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
