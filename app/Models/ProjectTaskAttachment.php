<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectTaskAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'task_index',
        'file_name',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
    ];

    /**
     * Get the project that owns the attachment
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}

