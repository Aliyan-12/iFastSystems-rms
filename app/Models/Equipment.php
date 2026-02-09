<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\CompanyScoped;

class Equipment extends Model
{
    use CompanyScoped;
    protected $table = 'equipments';
    protected $fillable = [
        'name', 
        'category_id', 
        'description',
        'requires_multiple_resources',
        'is_active',
        'company_id'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'requires_multiple_resources' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(EquipmentCategory::class, 'category_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function services()
    {
        return $this->hasMany(Service::class);
    }

    // Many-to-many relationship with services
    public function servicesMany()
    {
        return $this->belongsToMany(Service::class, 'service_equipment');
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

    public function servicesForEquipment(Equipment $equipment)
{
    // Optional: gate by role
    if (! $this->userCanUseSkills(Auth::user())) {
        return response()->json(['message' => 'Forbidden'], 403);
    }

    $services = $equipment->services() // requires Equipment::services() relation
        ->select('services.id', 'services.name')
        ->orderBy('services.name')
        ->get();

    return response()->json([
        'data' => $services,
    ]);
}
}
