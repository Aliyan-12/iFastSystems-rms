<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectServiceEquipment extends Model
{
    //
    protected $table = 'project_service_equipments';

     protected $fillable = ['project_service_id', 'equipment_id'];

    public function projectService()
    {
        return $this->belongsTo(ProjectService::class);
    }

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }
}
