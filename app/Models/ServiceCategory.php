<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\CompanyScoped;

class ServiceCategory extends Model
{
    use CompanyScoped;

    protected $fillable = [
        'name',
        'description',
        'icon',
        'color',
        'is_active',
        'sort_order',
        'company_id'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer'
    ];

    public function services()
    {
        return $this->hasMany(Service::class, 'category_id');
    }

    // Auto-assign icon based on category name
    public function getIconAttribute($value)
    {
        if ($value) {
            return $value;
        }

        $name = strtolower($this->name);
        
        $iconMap = [
            'web development' => 'mdi:web',
            'web' => 'mdi:web',
            'website' => 'mdi:web',
            'frontend' => 'mdi:monitor',
            'backend' => 'mdi:server',
            'full stack' => 'mdi:layers',
            'mobile development' => 'mdi:cellphone',
            'mobile' => 'mdi:cellphone',
            'ios' => 'mdi:apple',
            'android' => 'mdi:android',
            'system administration' => 'mdi:server',
            'system' => 'mdi:server',
            'admin' => 'mdi:server',
            'consulting' => 'mdi:lightbulb-on',
            'consult' => 'mdi:lightbulb-on',
            'design' => 'mdi:palette',
            'ui' => 'mdi:palette',
            'ux' => 'mdi:palette',
            'database' => 'mdi:database',
            'db' => 'mdi:database',
            'cloud' => 'mdi:cloud',
            'devops' => 'mdi:code-braces',
            'testing' => 'mdi:test-tube',
            'qa' => 'mdi:test-tube',
            'security' => 'mdi:shield',
            'networking' => 'mdi:network',
            'network' => 'mdi:network',
            'maintenance' => 'mdi:wrench',
            'support' => 'mdi:headset',
            'training' => 'mdi:school',
            'documentation' => 'mdi:file-document',
            'api' => 'mdi:api',
            'integration' => 'mdi:link',
            'migration' => 'mdi:arrow-right-bold',
            'deployment' => 'mdi:rocket-launch',
            'monitoring' => 'mdi:chart-line',
            'analytics' => 'mdi:chart-line',
            'e-commerce' => 'mdi:shopping',
            'ecommerce' => 'mdi:shopping',
            'cms' => 'mdi:content-copy',
            'content management' => 'mdi:content-copy',
            'seo' => 'mdi:search-web',
            'marketing' => 'mdi:bullhorn',
            'social media' => 'mdi:share',
            'social' => 'mdi:share',
            'automation' => 'mdi:robot',
            'ai' => 'mdi:robot',
            'machine learning' => 'mdi:robot',
            'ml' => 'mdi:robot',
            'data science' => 'mdi:chart-box',
            'data' => 'mdi:chart-box',
            'blockchain' => 'mdi:link-variant',
            'crypto' => 'mdi:bitcoin',
            'gaming' => 'mdi:gamepad-variant',
            'game' => 'mdi:gamepad-variant',
            'iot' => 'mdi:wifi',
            'hardware' => 'mdi:chip',
            'firmware' => 'mdi:chip',
            'embedded' => 'mdi:chip',
        ];

        foreach ($iconMap as $keyword => $icon) {
            if (str_contains($name, $keyword)) {
                return $icon;
            }
        }

        // Default icon if no match found
        return 'mdi:folder';
    }

    // Auto-assign color based on category name
    public function getColorAttribute($value)
    {
        if ($value) {
            return $value;
        }

        $name = strtolower($this->name);
        
        $colorMap = [
            'web development' => '#007bff',
            'web' => '#007bff',
            'website' => '#007bff',
            'frontend' => '#28a745',
            'backend' => '#6f42c1',
            'full stack' => '#17a2b8',
            'mobile development' => '#fd7e14',
            'mobile' => '#fd7e14',
            'ios' => '#000000',
            'android' => '#a4c639',
            'system administration' => '#ffc107',
            'system' => '#ffc107',
            'admin' => '#ffc107',
            'consulting' => '#6f42c1',
            'consult' => '#6f42c1',
            'design' => '#e83e8c',
            'ui' => '#e83e8c',
            'ux' => '#e83e8c',
            'database' => '#20c997',
            'db' => '#20c997',
            'cloud' => '#17a2b8',
            'devops' => '#6f42c1',
            'testing' => '#dc3545',
            'qa' => '#dc3545',
            'security' => '#dc3545',
            'networking' => '#28a745',
            'network' => '#28a745',
            'maintenance' => '#6c757d',
            'support' => '#17a2b8',
            'training' => '#fd7e14',
            'documentation' => '#6c757d',
            'api' => '#007bff',
            'integration' => '#28a745',
            'migration' => '#ffc107',
            'deployment' => '#dc3545',
            'monitoring' => '#17a2b8',
            'analytics' => '#6f42c1',
            'e-commerce' => '#28a745',
            'ecommerce' => '#28a745',
            'cms' => '#6c757d',
            'content management' => '#6c757d',
            'seo' => '#ffc107',
            'marketing' => '#e83e8c',
            'social media' => '#17a2b8',
            'social' => '#17a2b8',
            'automation' => '#6f42c1',
            'ai' => '#dc3545',
            'machine learning' => '#dc3545',
            'ml' => '#dc3545',
            'data science' => '#6f42c1',
            'data' => '#6f42c1',
            'blockchain' => '#fd7e14',
            'crypto' => '#ffc107',
            'gaming' => '#e83e8c',
            'game' => '#e83e8c',
            'iot' => '#17a2b8',
            'hardware' => '#6c757d',
            'firmware' => '#6c757d',
            'embedded' => '#6c757d',
        ];

        foreach ($colorMap as $keyword => $color) {
            if (str_contains($name, $keyword)) {
                return $color;
            }
        }

        // Default color if no match found
        return '#6c757d';
    }

}
