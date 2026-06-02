@extends('layouts.app')

@section('title', 'Edit Task')

@section('content')
<div class="header-action-bar">
    <div>
        <h1 class="page-title">Edit Task</h1>
        <p class="page-subtitle">Update details for Task: {{ $task->name }}</p>
    </div>
    <div>
        <a href="{{ route('tasks.show', $task->id) }}" class="btn btn-secondary">Cancel</a>
    </div>
</div>

<div class="glass-panel" style="max-width: 800px; margin: 0 auto;">
    <form action="{{ route('tasks.update', $task->id) }}" method="POST">
        @csrf
        @method('PUT')
        
        @if(Auth::user()->isEmployee())
            <!-- Employee layout: ONLY show status dropdown -->
            <div class="form-group">
                <label class="form-label" for="status">Task Status</label>
                <select id="status" name="status" class="form-control" required>
                    <option value="todo" {{ old('status', $task->status) === 'todo' ? 'selected' : '' }}>To Do</option>
                    <option value="in_progress" {{ old('status', $task->status) === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="in_review" {{ old('status', $task->status) === 'in_review' ? 'selected' : '' }}>In Review</option>
                    <option value="completed" {{ old('status', $task->status) === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="blocked" {{ old('status', $task->status) === 'blocked' ? 'selected' : '' }}>Blocked</option>
                </select>
                @error('status')
                    <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                @enderror
            </div>
            
            <div style="margin-top: 1.5rem; border-top: 1px solid var(--panel-border); padding-top: 1rem;">
                <p style="font-size: 0.85rem; color: var(--text-secondary); margin-bottom: 1rem;">
                    * As an Employee, you are restricted to updating only the status of this task. All other fields require Project Manager or Admin credentials.
                </p>
            </div>
        @else
            <!-- Admin / Manager full form -->
            <div class="form-group">
                <label class="form-label" for="project_id">Parent Project</label>
                <select id="project_id" name="project_id" class="form-control" required>
                    @foreach($projects as $proj)
                        <option value="{{ $proj->id }}" {{ old('project_id', $task->project_id) == $proj->id ? 'selected' : '' }}>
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
                <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $task->name) }}" required>
                @error('name')
                    <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="description">Task Description</label>
                <textarea id="description" name="description" rows="4" class="form-control" required>{{ old('description', $task->description) }}</textarea>
                @error('description')
                    <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                @enderror
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label class="form-label" for="priority">Priority Level</label>
                    <select id="priority" name="priority" class="form-control" required>
                        <option value="low" {{ old('priority', $task->priority) === 'low' ? 'selected' : '' }}>Low</option>
                        <option value="medium" {{ old('priority', $task->priority) === 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="high" {{ old('priority', $task->priority) === 'high' ? 'selected' : '' }}>High</option>
                        <option value="critical" {{ old('priority', $task->priority) === 'critical' ? 'selected' : '' }}>Critical</option>
                    </select>
                    @error('priority')
                        <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                    @enderror
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="status">Task Status</label>
                    <select id="status" name="status" class="form-control" required>
                        <option value="todo" {{ old('status', $task->status) === 'todo' ? 'selected' : '' }}>To Do</option>
                        <option value="in_progress" {{ old('status', $task->status) === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="in_review" {{ old('status', $task->status) === 'in_review' ? 'selected' : '' }}>In Review</option>
                        <option value="completed" {{ old('status', $task->status) === 'completed' ? 'selected' : '' }}>Completed</option>
                        <option value="blocked" {{ old('status', $task->status) === 'blocked' ? 'selected' : '' }}>Blocked</option>
                    </select>
                    @error('status')
                        <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                <div class="form-group">
                    <label class="form-label" for="deadline">Deadline</label>
                    <input type="datetime-local" id="deadline" name="deadline" class="form-control" value="{{ old('deadline', $task->deadline->format('Y-m-d\TH:i')) }}" required>
                    @error('deadline')
                        <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="estimated_hours">Estimated Hours</label>
                    <input type="number" step="0.5" id="estimated_hours" name="estimated_hours" class="form-control" value="{{ old('estimated_hours', $task->estimated_hours) }}" required>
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
                        <option value="{{ $employee->id }}" {{ old('employee_id', $currentAssigneeId) == $employee->id ? 'selected' : '' }}>
                            {{ $employee->name }} ({{ $employee->email }})
                        </option>
                    @endforeach
                </select>
                @error('employee_id')
                    <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                @enderror
            </div>
        @endif

        <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1.5rem;">Update Task</button>
    </form>
</div>
@endsection
