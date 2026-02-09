<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AvailabilityCalendar extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'day',
        'status',
        'available_from',
        'available_to',
        'reason',
    ];

    // Optional: Constant for days of week
    public const DAYS_OF_WEEK = [
        'monday',
        'tuesday',
        'wednesday',
        'thursday',
        'friday',
        'saturday',
        'sunday',
    ];

    /**
     * Relationship with User
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
