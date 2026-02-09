<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    protected $fillable = [
        'name',
        'code',
        'symbol',
        'country_id',
        'is_active',
        'is_current'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_current' => 'boolean',
    ];

    /**
     * Get the country that uses this currency
     */
    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * Get currency by country name
     */
    public static function getByCountryName($countryName)
    {
        return static::whereHas('country', function($query) use ($countryName) {
            $query->where('name', $countryName);
        })->first();
    }

    /**
     * Get the current active currency
     */
    public static function getCurrent()
    {
        return static::where('is_current', true)
            ->where('is_active', true)
            ->first() ?? static::where('code', 'USD')->first();
    }

    /**
     * Set a currency as current
     */
    public static function setCurrent($currencyId)
    {
        // First, set all currencies to not current
        static::query()->update(['is_current' => false]);
        
        // Then set the selected currency as current
        $currency = static::findOrFail($currencyId);
        $currency->update(['is_current' => true]);
        
        return $currency;
    }
}
