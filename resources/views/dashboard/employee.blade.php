@extends('layouts.app')

@section('title', 'Employee Dashboard')

@section('content')
<div class="header-action-bar">
    <div>
        <h1 class="page-title">Employee Dashboard</h1>
        <p class="page-subtitle">Track your assigned tasks, deadlines, and log progress hours.</p>
    </div>
</div>

<!-- Metrics Cards -->
<div class="metrics-grid">
    <div class="metric-card">
        <span class="metric-title">Assigned Tasks</span>
        <span class="metric-value">{{ $assignedCount }}</span>
    </div>
    <div class="metric-card accent-green">
        <span class="metric-title">Completed Tasks</span>
        <span class="metric-value">{{ $completedCount }}</span>
    </div>
    <div class="metric-card accent-red">
        <span class="metric-title">Tasks Due Soon</span>
        <span class="metric-value">{{ $dueSoon->count() }}</span>
    </div>
</div>

<div class="charts-grid">
    <!-- Tasks Due Soon -->
    <div class="glass-panel" style="margin-bottom: 0;">
        <h3 style="margin-bottom: 1.25rem;">Assigned Tasks Due Soon (Next 48 Hours)</h3>
        <div style="display: flex; flex-direction: column; gap: 1rem; max-height: 350px; overflow-y: auto; padding-right: 0.5rem;">
            @forelse($dueSoon as $task)
                <div style="border-bottom: 1px solid var(--panel-border); padding-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                        <div>
                            <a href="{{ route('tasks.show', $task->id) }}" style="font-weight: 600; color: var(--text-primary);">{{ $task->name }}</a>
                            <span style="display: block; font-size: 0.8rem; color: var(--text-secondary); margin-top: 0.1rem;">
                                Project: {{ $task->project->name }}
                            </span>
                        </div>
                        <span class="badge badge-priority-{{ $task->priority }}">{{ $task->priority }}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem;">
                        <span style="color: var(--status-blocked); font-weight: 600;">
                            Deadline: {{ $task->deadline->format('d M, g:i A') }} ({{ $task->deadline->diffForHumans() }})
                        </span>
                        <span class="badge badge-status-{{ $task->status }}">{{ $task->status }}</span>
                    </div>
                </div>
            @empty
                <p style="color: var(--text-muted); text-align: center; margin-top: 5rem;">No tasks due within 48 hours. Excellent!</p>
            @endforelse
        </div>
    </div>

    <!-- Recent Work Logs -->
    <div class="glass-panel" style="margin-bottom: 0;">
        <h3 style="margin-bottom: 1.25rem;">My Recent Work Logs & Manager Replies</h3>
        <div style="display: flex; flex-direction: column; gap: 1rem; max-height: 350px; overflow-y: auto; padding-right: 0.5rem;">
            @forelse($recentLogs as $log)
                <div style="border-bottom: 1px solid var(--panel-border); padding-bottom: 1rem; font-size: 0.9rem;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                        <strong style="color: var(--secondary);">{{ $log->task->name }}</strong>
                        <span style="color: var(--text-muted); font-size: 0.75rem;">{{ $log->created_at->diffForHumans() }}</span>
                    </div>
                    <p style="color: var(--text-primary); margin-bottom: 0.5rem; background: rgba(255,255,255,0.02); padding: 0.5rem; border-radius: var(--radius-sm);">
                        "{{ $log->description }}"
                    </p>
                    <div style="font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.5rem;">
                        Time Logged: <strong style="color: var(--text-primary);">{{ $log->hours_worked }} Hours</strong>
                    </div>

                    @foreach($log->replies as $reply)
                        <div style="margin-left: 1.5rem; margin-top: 0.5rem; padding: 0.5rem 0.75rem; border-left: 2px solid var(--primary); background: rgba(168,85,247,0.05); border-radius: 0 var(--radius-sm) var(--radius-sm) 0;">
                            <div style="display: flex; justify-content: space-between; font-size: 0.75rem; color: var(--text-secondary); margin-bottom: 0.25rem;">
                                <strong>{{ $reply->user->name }} (Manager)</strong>
                                <span>{{ $reply->created_at->diffForHumans() }}</span>
                            </div>
                            <p style="color: var(--text-primary); font-size: 0.85rem;">{{ $reply->reply }}</p>
                        </div>
                    @endforeach
                </div>
            @empty
                <p style="color: var(--text-muted); text-align: center; margin-top: 5rem;">No recent work logs submitted.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
