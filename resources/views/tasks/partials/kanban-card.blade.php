<div class="kanban-card" data-id="{{ $task->id }}">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.5rem; margin-bottom: 0.5rem;">
        <span class="badge badge-priority-{{ $task->priority }}" style="font-size: 0.65rem; padding: 0.15rem 0.5rem;">
            {{ $task->priority }}
        </span>
        <span style="font-size: 0.75rem; color: var(--text-muted);">Est: {{ $task->estimated_hours }}h</span>
    </div>
    
    <a href="{{ route('tasks.show', $task->id) }}" class="kanban-card-title" style="display: block; color: var(--text-primary); margin-bottom: 0.25rem;">
        {{ $task->name }}
    </a>
    
    <div style="font-size: 0.75rem; color: var(--text-secondary); margin-bottom: 0.75rem;">
        Proj: {{ $task->project->name }}
    </div>

    <div class="kanban-card-meta">
        <span style="font-weight: 500;">
            {{ $task->assignees->pluck('name')->join(', ') ?: 'Unassigned' }}
        </span>
        <span style="{{ $task->isOverdue() ? 'color: var(--status-blocked); font-weight: 700;' : '' }}">
            Due: {{ $task->deadline->format('d M') }}
        </span>
    </div>
</div>
