<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\CompanyScoped;

class EmailTemplate extends Model
{
    use HasFactory, CompanyScoped;

    protected $fillable = [
        'company_id',
        'name',
        'subject',
        'from_name',
        'body',
        'variables',
        'category',
        'is_active',
        'send_as_plaintext'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'send_as_plaintext' => 'boolean',
        'variables' => 'array',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Scope to get only active templates
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to filter by category
     */
    public function scopeCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Get template by name (company-specific first, then global)
     */
    public static function getByName($name, $companyId = null)
    {
        if ($companyId === null && auth()->check()) {
            $companyId = auth()->user()->company_id;
        }

        // First try to get company-specific template
        if ($companyId) {
            $template = static::where('name', $name)
                ->where('is_active', true)
                ->where('company_id', $companyId)
                ->first();

            if ($template) {
                return $template;
            }
        }

        // Fallback to global template
        return static::where('name', $name)
            ->where('is_active', true)
            ->whereNull('company_id')
            ->first();
    }

    /**
     * Check if the template is a global template
     */
    public function isGlobal(): bool
    {
        return is_null($this->company_id);
    }
}
