<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\CompanyScoped;

class Site extends Model
{
    use CompanyScoped;
    
    protected $fillable = [
        'company_id',
        'name',
        'address',
        'country',
        'city',
        'latitude',
        'longitude',
        'notes',
        'attachments',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'attachments' => 'array',
    ];

    // Relations
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', 1);
    }

    public function scopeInactive($query)
    {
        return $query->where('is_active', 0);
    }
}
