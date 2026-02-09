<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Team extends Model
{
    //

      protected $fillable = [
        'company_id',
        'resource_manager_id',
        'name',
        'type',
        'description',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function resourceManager()
    {
        return $this->belongsTo(User::class, 'resource_manager_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'team_user', 'team_id', 'user_id');
    }
}