<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\CompanyScoped;

class Service extends Model
{
    use CompanyScoped;

    protected $fillable = [
        'name',
        'description',
        'category_id',
        'parent_service_id',
        'equipment_id', // Keep for backward compatibility
        'planned_hours',
        'requires_multiple_resources',
        'is_active',
        'company_id',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'planned_hours' => 'integer',
        'requires_multiple_resources' => 'boolean',
    ];

    // Relations
    public function category()
    {
        return $this->belongsTo(ServiceCategory::class);
    }

    public function parentService()
    {
        return $this->belongsTo(ParentService::class, 'parent_service_id');
    }

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }

    // Many-to-many relationship with equipment
    public function equipments()
    {
        return $this->belongsToMany(Equipment::class, 'service_equipment');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function projectServices()
    {
        return $this->hasMany(ProjectService::class);
    }

    public function skills()
    {
        return $this->hasMany(Skill::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInactive($query)
    {
        return $query->where('is_active', false);
    }


    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }
}
