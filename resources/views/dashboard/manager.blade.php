@extends('layouts.app')

@section('title', 'Manager Dashboard')

@section('content')
<div class="header-action-bar">
    <div>
        <h1 class="page-title">Manager Dashboard</h1>
        <p class="page-subtitle">Manage your assigned projects and track employee workload.</p>
    </div>
    <div>
        <a href="{{ route('tasks.create') }}" class="btn btn-primary">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Create Task
        </a>
    </div>
</div>

<!-- Metrics Cards -->
<div class="metrics-grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));">
    <div class="metric-card accent-cyan">
        <span class="metric-title">Managed Projects</span>
        <span class="metric-value">{{ $managedProjects->count() }}</span>
    </div>
    <div class="metric-card accent-pink">
        <span class="metric-title">Active Tasks</span>
        <span class="metric-value">{{ $activeTasks }}</span>
    </div>
</div>

<div class="charts-grid">
    <!-- Managed Projects List -->
    <div class="glass-panel" style="margin-bottom: 0;">
        <h3 style="margin-bottom: 1.25rem;">Assigned Projects Status</h3>
        <div style="display: flex; flex-direction: column; gap: 1rem; max-height: 350px; overflow-y: auto; padding-right: 0.5rem;">
            @forelse($managedProjects as $project)
                <div style="border-bottom: 1px solid var(--panel-border); padding-bottom: 1rem;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <a href="{{ route('projects.show', $project->id) }}" style="font-weight: 600; color: var(--text-primary);">{{ $project->name }}</a>
                        <span class="badge badge-status-{{ $project->status }}">{{ $project->status }}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.25rem;">
                        <span>Progress</span>
                        <span>{{ $project->completion_percentage }}%</span>
                    </div>
                    <div class="progress-bar-container">
                        <div class="progress-bar-fill" style="width: {{ $project->completion_percentage }}%;"></div>
                    </div>
                </div>
            @empty
                <p style="color: var(--text-muted); text-align: center; margin-top: 2rem;">No projects assigned to you yet.</p>
            @endforelse
        </div>
    </div>

    <!-- Productivity Chart -->
    <div class="glass-panel" style="margin-bottom: 0;">
        <h3 style="margin-bottom: 1.25rem;">Employee Logged Hours</h3>
        <div style="height: 300px; position: relative;">
            @if(empty($chartData['labels']))
                <p style="color: var(--text-muted); text-align: center; margin-top: 5rem;">No hours logged by employees yet.</p>
            @else
                <canvas id="productivityChart"></canvas>
            @endif
        </div>
    </div>
</div>

<!-- Upcoming Deadlines -->
<div class="glass-panel" style="margin-top: 2rem;">
    <h3 style="margin-bottom: 1.5rem;">Upcoming Task Deadlines (Next 48 Hours)</h3>
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Task Name</th>
                    <th>Project</th>
                    <th>Assigned To</th>
                    <th>Deadline</th>
                    <th>Priority</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($upcomingDeadlines as $task)
                    <tr>
                        <td>
                            <a href="{{ route('tasks.show', $task->id) }}" style="font-weight: 600;">{{ $task->name }}</a>
                        </td>
                        <td>{{ $task->project->name }}</td>
                        <td>{{ $task->assignees->pluck('name')->join(', ') ?: 'Unassigned' }}</td>
                        <td>
                            <span style="color: var(--status-blocked); font-weight: 600;">
                                {{ $task->deadline->format('d M, g:i A') }} ({{ $task->deadline->diffForHumans() }})
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-priority-{{ $task->priority }}">{{ $task->priority }}</span>
                        </td>
                        <td>
                            <span class="badge badge-status-{{ $task->status }}">{{ $task->status }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 2rem 0;">
                            No active tasks with deadlines due in the next 48 hours.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if(!empty($chartData['labels']))
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('productivityChart').getContext('2d');
        const data = @json($chartData);
        
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: data.labels,
                datasets: [{
                    data: data.hours,
                    backgroundColor: [
                        'rgba(6, 182, 212, 0.7)',
                        'rgba(168, 85, 247, 0.7)',
                        'rgba(244, 63, 94, 0.7)',
                        'rgba(16, 185, 129, 0.7)',
                        'rgba(245, 158, 11, 0.7)'
                    ],
                    borderColor: 'rgba(255, 255, 255, 0.1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#94a3b8' }
                    }
                }
            }
        });
    });
</script>
@endif
@endsection
