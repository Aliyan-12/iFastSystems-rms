<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rate extends Model
{
    //

     protected $fillable = [
        'user_id',
        'rate_type',
        'rate',
    ];

    // Relations
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
