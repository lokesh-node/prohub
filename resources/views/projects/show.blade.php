@extends('layouts.app')

@section('title', $project->name)

@section('content')
<div class="header-action-bar">
    <div>
        <h1 class="page-title">{{ $project->name }}</h1>
        <p class="page-subtitle">Project details, timeline, and associated task list.</p>
    </div>
    <div style="display: flex; gap: 0.5rem;">
        <a href="{{ route('projects.index') }}" class="btn btn-secondary">Back to Projects</a>
        @if(Auth::user()->isAdmin() || (Auth::user()->isManager() && $project->manager_id === Auth::id()))
            <a href="{{ route('tasks.create') }}?project_id={{ $project->id }}" class="btn btn-primary">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Add Task
            </a>
        @endif
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; align-items: start;">
    <!-- Project info -->
    <div class="glass-panel">
        <h3 style="margin-bottom: 1rem; color: var(--secondary);">About Project</h3>
        <p style="font-size: 1.05rem; margin-bottom: 2rem;">{{ $project->description }}</p>
        
        <h3 style="margin-bottom: 1.25rem;">Project Task List</h3>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Task Name</th>
                        <th>Assignee</th>
                        <th>Deadline</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($project->tasks as $task)
                        <tr>
                            <td>
                                <a href="{{ route('tasks.show', $task->id) }}" style="font-weight: 600;">{{ $task->name }}</a>
                            </td>
                            <td>{{ $task->assignees->pluck('name')->join(', ') ?: 'Unassigned' }}</td>
                            <td>
                                <span style="{{ $task->isOverdue() ? 'color: var(--status-blocked); font-weight: 600;' : '' }}">
                                    {{ $task->deadline->format('d M Y') }}
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-priority-{{ $task->priority }}">{{ $task->priority }}</span>
                            </td>
                            <td>
                                <span class="badge badge-status-{{ $task->status }}">{{ $task->status }}</span>
                            </td>
                            <td style="text-align: right;">
                                <a href="{{ route('tasks.show', $task->id) }}" class="btn btn-secondary" style="padding: 0.3rem 0.6rem; font-size: 0.8rem;">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 2rem 0;">No tasks created for this project yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Metadata Sidebar panel -->
    <div style="display: flex; flex-direction: column; gap: 2rem;">
        <div class="glass-panel">
            <h3 style="margin-bottom: 1.5rem; color: var(--primary);">Project Status</h3>
            
            <div style="margin-bottom: 1.5rem;">
                <span class="form-label">Current Progress</span>
                <div style="display: flex; justify-content: space-between; align-items: center; font-size: 1.1rem; font-weight: 700; margin-bottom: 0.5rem;">
                    <span>Completion Rate</span>
                    <span style="color: var(--secondary);">{{ $project->completion_percentage }}%</span>
                </div>
                <div class="progress-bar-container" style="height: 12px;">
                    <div class="progress-bar-fill" style="width: {{ $project->completion_percentage }}%;"></div>
                </div>
            </div>

            <div style="margin-bottom: 1rem; border-top: 1px solid var(--panel-border); padding-top: 1rem;">
                <span class="form-label">Status Badge</span>
                <span class="badge badge-status-{{ $project->status }}" style="font-size: 0.85rem; padding: 0.4rem 1rem;">{{ $project->status }}</span>
            </div>

            <div style="margin-bottom: 1rem; border-top: 1px solid var(--panel-border); padding-top: 1rem;">
                <span class="form-label">Timeline</span>
                <p style="font-size: 0.95rem; font-weight: 500;">
                    Start: <strong style="color: var(--text-primary);">{{ $project->start_date->format('d M, Y') }}</strong><br>
                    End: <strong style="color: var(--text-primary);">{{ $project->end_date->format('d M, Y') }}</strong>
                </p>
            </div>

            <div style="border-top: 1px solid var(--panel-border); padding-top: 1rem;">
                <span class="form-label">Assigned Manager</span>
                <div style="font-weight: 600; font-size: 1.05rem;">{{ $project->manager->name }}</div>
                <div style="font-size: 0.85rem; color: var(--text-secondary);">{{ $project->manager->email }}</div>
            </div>
        </div>
    </div>
</div>
@endsection
