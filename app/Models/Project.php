<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $fillable = [
        'company_id', 
        'project_manager_id',
        'original_project_manager_id',
        'work_station_id',
        'portal_client_id',
        'name', 
        'description', 
        'country',
        'start_date', 
        'end_date', 
        'budget',
        'status',
        'stage',
        'is_confirmed',
        'is_partially_confirmed',
        'work_plan',
        'work_plan_notes',
        'project_manager_margin',
        'risk_allocation',
        'selling_margin',
        'selling_price',
        'job_type',
        'is_temporary_pm',
        'confirmed_resource_managers',
    ];

    protected $casts = [
        'work_plan' => 'array',
        'confirmed_resource_managers' => 'array',
        'start_date' => 'date',
        'end_date' => 'date',
        'budget' => 'decimal:2'
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function portalClient()
    {
        return $this->belongsTo(PortalClient::class);
    }

    public function projectManager()
    {
        return $this->belongsTo(User::class, 'project_manager_id');
    }

    public function originalProjectManager()
    {
        return $this->belongsTo(User::class, 'original_project_manager_id');
    }

    public function workStation()
    {
        return $this->belongsTo(Site::class, 'work_station_id');
    }

    public function services()
    {
        return $this->hasMany(ProjectService::class);
    }

    public function projectServices()
    {
        return $this->hasMany(ProjectService::class);
    }

    public function resourceAllocations()
    {
        return $this->hasMany(ResourceAllocation::class);
    }

    public function equipments()
    {
        return $this->hasManyThrough(Equipment::class, ProjectService::class);
    }

    public function clients()
    {
        return $this->belongsToMany(User::class, 'client_project', 'project_id', 'user_id');
    }

    public function taskAttachments()
    {
        return $this->hasMany(ProjectTaskAttachment::class);
    }

    /**
     * Get work plan tasks
     */
    public function getWorkPlanTasks()
    {
        return $this->work_plan ?? [];
    }

    /**
     * Add a task to work plan
     */
    public function addWorkPlanTask($task)
    {
        $workPlan = $this->work_plan ?? [];
        $workPlan[] = $task;
        $this->work_plan = $workPlan;
        return $this;
    }

    /**
     * Update a task in work plan
     */
    public function updateWorkPlanTask($index, $task)
    {
        $workPlan = $this->work_plan ?? [];
        if (isset($workPlan[$index])) {
            // Merge new task data with existing task data to preserve all fields
            $workPlan[$index] = array_merge($workPlan[$index], $task);
            $this->work_plan = $workPlan;
        }
        return $this;
    }

    /**
     * Remove a task from work plan
     */
    public function removeWorkPlanTask($index)
    {
        $workPlan = $this->work_plan ?? [];
        if (isset($workPlan[$index])) {
            unset($workPlan[$index]);
            $this->work_plan = array_values($workPlan); // Re-index array
        }
        return $this;
    }
}
