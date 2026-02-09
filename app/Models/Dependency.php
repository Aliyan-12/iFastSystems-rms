<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dependency extends Model
{
    //

     protected $fillable = [
        'service_id',
        'depends_on_service_id',
    ];

    // Relations
    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function dependsOn()
    {
        return $this->belongsTo(Service::class, 'depends_on_service_id');
    }
}
