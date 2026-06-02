@extends('layouts.app')

@section('title', 'System Reports')

@section('content')
<div class="header-action-bar">
    <div>
        <h1 class="page-title">Analytics & Reports</h1>
        <p class="page-subtitle">Detailed completion statistics for projects and employee efficiency.</p>
    </div>
</div>

<!-- Project Reports Section -->
<div class="glass-panel">
    <h3 style="margin-bottom: 1.5rem; color: var(--secondary);">Project Progress Reports</h3>
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Project Name</th>
                    <th>Manager</th>
                    <th>Total Tasks</th>
                    <th>Completed</th>
                    <th>Pending</th>
                    <th>Total Logged Hours</th>
                    <th>Completion %</th>
                </tr>
            </thead>
            <tbody>
                @forelse($projectReports as $report)
                    <tr>
                        <td>
                            <a href="{{ route('projects.show', $report['project']->id) }}" style="font-weight: 600;">
                                {{ $report['project']->name }}
                            </a>
                        </td>
                        <td>{{ $report['project']->manager->name }}</td>
                        <td>{{ $report['total_tasks'] }}</td>
                        <td style="color: var(--status-completed); font-weight: 600;">{{ $report['completed_tasks'] }}</td>
                        <td style="color: var(--status-review); font-weight: 600;">{{ $report['pending_tasks'] }}</td>
                        <td>{{ $report['total_hours_logged'] }} Hours</td>
                        <td style="width: 200px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; margin-bottom: 0.25rem; font-weight: 700;">
                                <span>{{ $report['completion_rate'] }}%</span>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar-fill" style="width: {{ $report['completion_rate'] }}%;"></div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 2rem 0;">No projects to report.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Employee Reports Section -->
<div class="glass-panel" style="margin-top: 2.5rem;">
    <h3 style="margin-bottom: 1.5rem; color: var(--primary);">Employee Workload & Productivity Reports</h3>
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Employee Name</th>
                    <th>Email Address</th>
                    <th>Assigned Tasks</th>
                    <th>Completed Tasks</th>
                    <th>Avg Completion Time</th>
                    <th>Total Hours Logged</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employeeReports as $report)
                    <tr>
                        <td>
                            <strong>{{ $report['employee']->name }}</strong>
                        </td>
                        <td>{{ $report['employee']->email }}</td>
                        <td>{{ $report['assigned_tasks'] }} Tasks</td>
                        <td style="color: var(--status-completed); font-weight: 600;">{{ $report['completed_tasks'] }} Tasks</td>
                        <td>
                            @if($report['avg_completion_time'] > 0)
                                <strong style="color: var(--secondary);">{{ $report['avg_completion_time'] }} Hours</strong>
                            @else
                                <span style="color: var(--text-muted); font-style: italic;">N/A</span>
                            @endif
                        </td>
                        <td>
                            <strong style="color: var(--primary);">{{ $report['total_logged_hours'] }} Hours</strong>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 2rem 0;">No employees available to report.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
