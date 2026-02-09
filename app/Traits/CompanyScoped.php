<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait CompanyScoped
{
    protected static function bootCompanyScoped()
    {
       static::addGlobalScope('company', function (Builder $builder) {
            if (app()->has('company_id') && auth()->check()) {
                if (auth()->user()->role !== 'super_admin') {
                   $builder->where('company_id', app('company_id'));
                }
            }
        });
    }
}
