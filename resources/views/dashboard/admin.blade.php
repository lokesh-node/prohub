@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<div class="header-action-bar">
    <div>
        <h1 class="page-title">Admin Dashboard</h1>
        <p class="page-subtitle">Overview of system operations and progress metrics.</p>
    </div>
    <div>
        <a href="{{ route('projects.create') }}" class="btn btn-primary">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Create Project
        </a>
    </div>
</div>

<!-- Metrics Cards -->
<div class="metrics-grid">
    <div class="metric-card">
        <span class="metric-title">Total Projects</span>
        <span class="metric-value">{{ $totalProjects }}</span>
    </div>
    <div class="metric-card accent-cyan">
        <span class="metric-title">Total Tasks</span>
        <span class="metric-value">{{ $totalTasks }}</span>
    </div>
    <div class="metric-card accent-pink">
        <span class="metric-title">Active Employees</span>
        <span class="metric-value">{{ $activeEmployees }}</span>
    </div>
    <div class="metric-card accent-red">
        <span class="metric-title">Overdue Tasks</span>
        <span class="metric-value">{{ $overdueTasks }}</span>
    </div>
    <div class="metric-card accent-green">
        <span class="metric-title">Completed Tasks</span>
        <span class="metric-value">{{ $completedTasks }}</span>
    </div>
</div>

<div class="charts-grid">
    <!-- Chart Container -->
    <div class="glass-panel" style="margin-bottom: 0;">
        <h3 style="margin-bottom: 1.5rem;">Project Progress Overview</h3>
        <div style="height: 300px; position: relative;">
            <canvas id="projectsChart"></canvas>
        </div>
    </div>

    <!-- Recent Activity log -->
    <div class="glass-panel" style="margin-bottom: 0; display: flex; flex-direction: column;">
        <h3 style="margin-bottom: 1.5rem;">System Activity Audit Log</h3>
        <div style="overflow-y: auto; flex-grow: 1; max-height: 300px; padding-right: 0.5rem;">
            @forelse($recentLogs as $log)
                <div style="padding: 0.75rem; border-bottom: 1px solid var(--panel-border); font-size: 0.85rem; display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem;">
                    <div>
                        <strong style="color: var(--text-primary);">{{ $log->user ? $log->user->name : 'System' }}</strong>
                        <span style="color: var(--text-secondary);">performed</span>
                        <code style="background: rgba(255,255,255,0.05); padding: 0.1rem 0.3rem; border-radius: 4px; color: var(--secondary);">{{ $log->action }}</code>
                        <span style="color: var(--text-muted);">on {{ $log->entity_type }} #{{ $log->entity_id }}</span>
                    </div>
                    <span style="color: var(--text-muted); font-size: 0.75rem; white-space: nowrap;">{{ $log->created_at->diffForHumans() }}</span>
                </div>
            @empty
                <p style="color: var(--text-muted); text-align: center; margin-top: 2rem;">No recent activities found.</p>
            @endforelse
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const ctx = document.getElementById('projectsChart').getContext('2d');
        const data = @json($chartData);
        
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Completion %',
                    data: data.completion,
                    backgroundColor: 'rgba(168, 85, 247, 0.6)',
                    borderColor: 'rgba(168, 85, 247, 1)',
                    borderWidth: 1,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: { color: 'rgba(255,255,255,0.05)' },
                        ticks: { color: '#94a3b8' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#94a3b8' }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    });
</script>
@endsection
