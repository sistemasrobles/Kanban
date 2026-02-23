<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TaskProgress extends Model
{
    use HasFactory;

    protected $table = 'task_progress';

    protected $fillable = [
        'task_id', 'user_id', 'description',
        'percent_complete', 'work_date', 'hours_worked',
    ];

    protected $casts = [
        'work_date'        => 'date',
        'percent_complete' => 'integer',
        'hours_worked'     => 'integer',
    ];

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function attachments()
    {
        return $this->hasMany(TaskAttachment::class, 'task_progress_id');
    }
}
