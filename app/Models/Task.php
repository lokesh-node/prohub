<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

use App\Traits\Auditable;

class Task extends Model
{
    use Auditable;
    protected $fillable = [
        'name',
        'description',
        'priority',
        'status',
        'deadline',
        'project_id',
        'estimated_hours',
        'created_by'
    ];

    protected $casts = [
        'deadline' => 'datetime',
        'estimated_hours' => 'decimal:2'
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_assignments', 'task_id', 'user_id')
                    ->withPivot('assigned_at')
                    ->withTimestamps();
    }

    public function workLogs(): HasMany
    {
        return $this->hasMany(WorkLog::class);
    }

    public function sentReminders(): HasMany
    {
        return $this->hasMany(SentReminder::class);
    }

    public function isOverdue(): bool
    {
        return $this->status !== 'completed' && $this->deadline->isPast();
    }

    public function scopeFilter($query, array $filters)
    {
        $query->when($filters['status'] ?? null, function ($query, $status) {
            $query->where('status', $status);
        });

        $query->when($filters['priority'] ?? null, function ($query, $priority) {
            $query->where('priority', $priority);
        });

        $query->when($filters['employee_id'] ?? null, function ($query, $employeeId) {
            $query->whereHas('assignees', function ($query) use ($employeeId) {
                $query->where('users.id', $employeeId);
            });
        });

        $query->when($filters['deadline_start'] ?? null, function ($query, $start) {
            $query->where('deadline', '>=', $start);
        });

        $query->when($filters['deadline_end'] ?? null, function ($query, $end) {
            $query->where('deadline', '<=', $end);
        });

        $query->when($filters['search'] ?? null, function ($query, $search) {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
            });
        });
    }
}
