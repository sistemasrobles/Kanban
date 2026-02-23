<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title', 'description', 'status', 'priority',
        'zone_id', 'assigned_to', 'created_by',
        'due_date', 'progress_percent', 'notes',
    ];

    protected $casts = [
        'due_date'         => 'date',
        'progress_percent' => 'integer',
    ];

    const STATUS_PENDING     = 'pending';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_REVIEW      = 'review';
    const STATUS_DONE        = 'done';
    const STATUS_CANCELLED   = 'cancelled';

    const STATUSES = [
        self::STATUS_PENDING     => 'Pendiente',
        self::STATUS_IN_PROGRESS => 'En Progreso',
        self::STATUS_REVIEW      => 'En Revisión',
        self::STATUS_DONE        => 'Completado',
        self::STATUS_CANCELLED   => 'Cancelado',
    ];

    const PRIORITY_LOW    = 'low';
    const PRIORITY_MEDIUM = 'medium';
    const PRIORITY_HIGH   = 'high';
    const PRIORITY_URGENT = 'urgent';

    const PRIORITIES = [
        self::PRIORITY_LOW    => 'Baja',
        self::PRIORITY_MEDIUM => 'Media',
        self::PRIORITY_HIGH   => 'Alta',
        self::PRIORITY_URGENT => 'Urgente',
    ];

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function progress()
    {
        return $this->hasMany(TaskProgress::class);
    }

    public function attachments()
    {
        return $this->hasMany(TaskAttachment::class);
    }
}
