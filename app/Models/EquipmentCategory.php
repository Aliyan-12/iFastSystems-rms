<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\CompanyScoped;
class EquipmentCategory extends Model
{
    use CompanyScoped;
     protected $fillable = ['name', 'description','is_active','company_id'];

    public function equipment()
    {
        return $this->hasMany(Equipment::class, 'category_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
