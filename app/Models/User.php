<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'country',
        'city',
        'longitude',
        'latitude',
        'address',
        'per_hour_rate',
        'profile_image',
        'is_active',
        'company_id',
        'resource_manager_id',
        'type',
        'two_factor_enabled',
        'two_factor_code',
        'two_factor_expires_at'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function teams()
    {
        return $this->belongsToMany(Team::class, 'team_user', 'user_id', 'team_id');
    }

    public function resourceManager()
    {
        return $this->belongsTo(User::class, 'resource_manager_id');
    }

    public function managedResources()
    {
        return $this->hasMany(User::class, 'resource_manager_id');
    }

    public function managedTeams()
    {
        return $this->hasMany(Team::class, 'resource_manager_id');
    }

    /**
     * Scope a query to only include active users.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    // app/Models/User.php

public function getInitialsAttribute(): string
{
    $parts = preg_split('/\s+/', trim($this->name ?: ''));
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $initials .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $initials ?: 'U';
}

public function skills()
{
    return $this->hasMany(Skill::class, 'user_id');
}

public function availableHours()
{
    return $this->hasMany(AvailabilityCalendar::class, 'user_id');
}

public function projects()
{
    return $this->belongsToMany(Project::class, 'client_project', 'user_id', 'project_id');
}

public function resourceAllocations()
{
    return $this->hasMany(ResourceAllocation::class, 'user_id');
}

}

