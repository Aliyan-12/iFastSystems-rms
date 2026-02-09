<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectService extends Model
{
    //

     protected $fillable = [
        'project_id',
        'service_id',
        'planned_hours',
    ];

    // Relations
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function equipments()
    {
        return $this->hasMany(ProjectServiceEquipment::class);
    }

    public function projectServiceEquipments()
    {
        return $this->hasMany(ProjectServiceEquipment::class);
    }
}
