<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

use App\Traits\Auditable;

class WorkLog extends Model
{
    use Auditable;
    protected $fillable = [
        'task_id',
        'user_id',
        'description',
        'hours_worked',
        'attachment_path'
    ];

    protected $casts = [
        'hours_worked' => 'decimal:2'
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function replies(): HasMany
    {
        return $this->hasMany(LogReply::class);
    }

    public function scopeFilter($query, array $filters)
    {
        $query->when($filters['employee_id'] ?? null, function ($query, $employeeId) {
            $query->where('user_id', $employeeId);
        });

        $query->when($filters['project_id'] ?? null, function ($query, $projectId) {
            $query->whereHas('task', function ($query) use ($projectId) {
                $query->where('project_id', $projectId);
            });
        });

        $query->when($filters['date_start'] ?? null, function ($query, $start) {
            $query->whereDate('created_at', '>=', $start);
        });

        $query->when($filters['date_end'] ?? null, function ($query, $end) {
            $query->whereDate('created_at', '<=', $end);
        });

        $query->when($filters['search'] ?? null, function ($query, $search) {
            $query->where('description', 'like', "%{$search}%");
        });
    }
}
