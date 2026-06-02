@extends('layouts.app')

@section('title', 'Tasks')

@section('content')
<div class="header-action-bar">
    <div>
        <h1 class="page-title">Tasks</h1>
        <p class="page-subtitle">View and update task logs, track history and details.</p>
    </div>
    <div style="display: flex; gap: 0.5rem;">
        <a href="{{ route('tasks.kanban') }}" class="btn btn-secondary">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>
            Kanban Board
        </a>
        @if(Auth::user()->isAdmin() || Auth::user()->isManager())
            <a href="{{ route('tasks.create') }}" class="btn btn-primary">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Create Task
            </a>
        @endif
    </div>
</div>

<!-- Filters Panel -->
<div class="glass-panel">
    <form action="{{ route('tasks.index') }}" method="GET" class="filters-panel">
        <div>
            <label class="form-label" for="search">Search</label>
            <input type="text" id="search" name="search" class="form-control" placeholder="Search task name..." value="{{ request('search') }}">
        </div>
        <div>
            <label class="form-label" for="status">Status</label>
            <select id="status" name="status" class="form-control">
                <option value="">All Statuses</option>
                <option value="todo" {{ request('status') === 'todo' ? 'selected' : '' }}>To Do</option>
                <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                <option value="in_review" {{ request('status') === 'in_review' ? 'selected' : '' }}>In Review</option>
                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                <option value="blocked" {{ request('status') === 'blocked' ? 'selected' : '' }}>Blocked</option>
            </select>
        </div>
        <div>
            <label class="form-label" for="priority">Priority</label>
            <select id="priority" name="priority" class="form-control">
                <option value="">All Priorities</option>
                <option value="low" {{ request('priority') === 'low' ? 'selected' : '' }}>Low</option>
                <option value="medium" {{ request('priority') === 'medium' ? 'selected' : '' }}>Medium</option>
                <option value="high" {{ request('priority') === 'high' ? 'selected' : '' }}>High</option>
                <option value="critical" {{ request('priority') === 'critical' ? 'selected' : '' }}>Critical</option>
            </select>
        </div>
        @if(!Auth::user()->isEmployee())
            <div>
                <label class="form-label" for="employee_id">Assigned Employee</label>
                <select id="employee_id" name="employee_id" class="form-control">
                    <option value="">All Employees</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ request('employee_id') == $emp->id ? 'selected' : '' }}>{{ $emp->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div>
            <label class="form-label" for="deadline_start">Deadline From</label>
            <input type="date" id="deadline_start" name="deadline_start" class="form-control" value="{{ request('deadline_start') }}">
        </div>
        <div>
            <label class="form-label" for="deadline_end">Deadline To</label>
            <input type="date" id="deadline_end" name="deadline_end" class="form-control" value="{{ request('deadline_end') }}">
        </div>
        <div style="display: flex; gap: 0.5rem;">
            <a href="{{ route('tasks.index') }}" class="btn btn-secondary" style="padding: 0.85rem 1rem;">Reset</a>
            <button type="submit" class="btn btn-primary" style="padding: 0.85rem 1.5rem;">Filter</button>
        </div>
    </form>
</div>

<!-- Tasks Table -->
<div class="glass-panel">
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Task Name</th>
                    <th>Project</th>
                    <th>Assigned Employee</th>
                    <th>Deadline</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tasks as $task)
                    <tr>
                        <td>
                            <a href="{{ route('tasks.show', $task->id) }}" style="font-weight: 600; font-size: 1.05rem;">{{ $task->name }}</a>
                            <span style="display: block; font-size: 0.75rem; color: var(--text-muted); margin-top: 0.15rem;">
                                Estimated: {{ $task->estimated_hours }} Hours
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('projects.show', $task->project->id) }}" style="color: var(--text-secondary);">{{ $task->project->name }}</a>
                        </td>
                        <td>{{ $task->assignees->pluck('name')->join(', ') ?: 'Unassigned' }}</td>
                        <td>
                            <span style="{{ $task->isOverdue() ? 'color: var(--status-blocked); font-weight: 700;' : '' }}">
                                {{ $task->deadline->format('d M Y, g:i A') }}
                                @if($task->isOverdue())
                                    <span style="font-size: 0.75rem; text-transform: uppercase; font-weight: 900; display: block; color: var(--status-blocked);">Overdue</span>
                                @endif
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-priority-{{ $task->priority }}">{{ $task->priority }}</span>
                        </td>
                        <td>
                            <span class="badge badge-status-{{ $task->status }}">{{ $task->status }}</span>
                        </td>
                        <td style="text-align: right;">
                            <div style="display: inline-flex; gap: 0.5rem;">
                                <a href="{{ route('tasks.show', $task->id) }}" class="btn btn-secondary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;">View</a>
                                @if(Auth::user()->isAdmin() || Auth::user()->isManager())
                                    <a href="{{ route('tasks.edit', $task->id) }}" class="btn btn-secondary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem; border-color: rgba(168,85,247,0.3); color: var(--primary);">Edit</a>
                                @endif
                                @if(Auth::user()->isAdmin())
                                    <form action="{{ route('tasks.destroy', $task->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this task?')" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;">Delete</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align: center; color: var(--text-muted); padding: 3rem 0;">No tasks found matching criteria.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <div style="margin-top: 1.5rem;">
        {{ $tasks->links() }}
    </div>
</div>
@endsection
