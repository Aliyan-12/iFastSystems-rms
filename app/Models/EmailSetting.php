<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\CompanyScoped;

class EmailSetting extends Model
{
    use HasFactory, CompanyScoped;

    protected $fillable = [
        'company_id',
        'smtp_host',
        'smtp_port',
        'smtp_encryption',
        'smtp_username',
        'smtp_password',
        'from_address',
        'from_name',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'smtp_port' => 'integer',
    ];

    protected $hidden = [
        'smtp_password'
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the active email setting for the current company
     */
    public static function getActive()
    {
        return static::where('is_active', true)
            ->where('company_id', auth()->user()->company_id ?? null)
            ->first();
    }

    /**
     * Scope to get only active settings
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
