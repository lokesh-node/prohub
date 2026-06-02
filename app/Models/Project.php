<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

use App\Traits\Auditable;

class Project extends Model
{
    use Auditable;
    protected $fillable = [
        'name',
        'description',
        'start_date',
        'end_date',
        'status',
        'manager_id'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    // Accessor for project completion rate
    public function getCompletionPercentageAttribute(): float
    {
        $total = $this->tasks()->count();
        if ($total === 0) {
            return 0.0;
        }

        $completed = $this->tasks()->where('status', 'completed')->count();
        return round(($completed / $total) * 100, 2);
    }

    public function scopeFilter($query, array $filters)
    {
        $query->when($filters['status'] ?? null, function ($query, $status) {
            $query->where('status', $status);
        });

        $query->when($filters['manager_id'] ?? null, function ($query, $managerId) {
            $query->where('manager_id', $managerId);
        });

        $query->when($filters['start_date'] ?? null, function ($query, $startDate) {
            $query->where('start_date', '>=', $startDate);
        });

        $query->when($filters['end_date'] ?? null, function ($query, $endDate) {
            $query->where('end_date', '<=', $endDate);
        });

        $query->when($filters['search'] ?? null, function ($query, $search) {
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
            });
        });
    }
}
