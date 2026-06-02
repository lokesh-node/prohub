@extends('layouts.app')

@section('title', 'Create Task')

@section('content')
<div class="header-action-bar">
    <div>
        <h1 class="page-title">Create Task</h1>
        <p class="page-subtitle">Add a new task inside a project and assign it to an employee.</p>
    </div>
    <div>
        <a href="{{ route('tasks.index') }}" class="btn btn-secondary">Back to Tasks</a>
    </div>
</div>

<div class="glass-panel" style="max-width: 800px; margin: 0 auto;">
    <form action="{{ route('tasks.store') }}" method="POST">
        @csrf
        
        <div class="form-group">
            <label class="form-label" for="project_id">Parent Project</label>
            <select id="project_id" name="project_id" class="form-control" required>
                <option value="" disabled selected>Select a Project...</option>
                @foreach($projects as $proj)
                    <option value="{{ $proj->id }}" {{ (old('project_id') == $proj->id || $selectedProjectId == $proj->id) ? 'selected' : '' }}>
                        {{ $proj->name }}
                    </option>
                @endforeach
            </select>
            @error('project_id')
                <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="name">Task Name</label>
            <input type="text" id="name" name="name" class="form-control" placeholder="e.g. API Integration Gateway" value="{{ old('name') }}" required>
            @error('name')
                <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
        </div>

        <div class="form-group">
            <label class="form-label" for="description">Task Description</label>
            <textarea id="description" name="description" rows="4" class="form-control" placeholder="Provide full details of what needs to be accomplished..." required>{{ old('description') }}</textarea>
            @error('description')
                <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
            <div class="form-group">
                <label class="form-label" for="priority">Priority Level</label>
                <select id="priority" name="priority" class="form-control" required>
                    <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>Low</option>
                    <option value="medium" {{ old('priority', 'medium') === 'medium' ? 'selected' : '' }}>Medium</option>
                    <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>High</option>
                    <option value="critical" {{ old('priority') === 'critical' ? 'selected' : '' }}>Critical</option>
                </select>
                @error('priority')
                    <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                @enderror
            </div>
            
            <div class="form-group">
                <label class="form-label" for="status">Initial Status</label>
                <select id="status" name="status" class="form-control" required>
                    <option value="todo" {{ old('status') === 'todo' ? 'selected' : '' }}>To Do</option>
                    <option value="in_progress" {{ old('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="in_review" {{ old('status') === 'in_review' ? 'selected' : '' }}>In Review</option>
                    <option value="completed" {{ old('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="blocked" {{ old('status') === 'blocked' ? 'selected' : '' }}>Blocked</option>
                </select>
                @error('status')
                    <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
            <div class="form-group">
                <label class="form-label" for="deadline">Deadline</label>
                <input type="datetime-local" id="deadline" name="deadline" class="form-control" value="{{ old('deadline') }}" required>
                @error('deadline')
                    <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="estimated_hours">Estimated Hours</label>
                <input type="number" step="0.5" id="estimated_hours" name="estimated_hours" class="form-control" placeholder="e.g. 12.5" value="{{ old('estimated_hours') }}" required>
                @error('estimated_hours')
                    <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="employee_id">Assigned Employee</label>
            <select id="employee_id" name="employee_id" class="form-control">
                <option value="">Unassigned</option>
                @foreach($employees as $employee)
                    <option value="{{ $employee->id }}" {{ old('employee_id') == $employee->id ? 'selected' : '' }}>{{ $employee->name }} ({{ $employee->email }})</option>
                @endforeach
            </select>
            @error('employee_id')
                <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1.5rem;">Create Task</button>
    </form>
</div>
@endsection
