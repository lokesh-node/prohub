@extends('layouts.app')

@section('title', $task->name)

@section('content')
<div class="header-action-bar">
    <div>
        <h1 class="page-title">{{ $task->name }}</h1>
        <p class="page-subtitle">Task details, employee work logs, and history timeline.</p>
    </div>
    <div style="display: flex; gap: 0.5rem;">
        <a href="{{ route('tasks.index') }}" class="btn btn-secondary">Back to Tasks</a>
        @if(Auth::user()->isAdmin() || Auth::user()->isManager() || (Auth::user()->isEmployee() && $task->assignees()->where('users.id', Auth::id())->exists()))
            <a href="{{ route('tasks.edit', $task->id) }}" class="btn btn-primary" style="background: linear-gradient(135deg, var(--secondary) 0%, #0891b2 100%); box-shadow: 0 4px 15px rgba(6, 182, 212, 0.3);">
                Edit Task
            </a>
        @endif
    </div>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem; align-items: start;">
    
    <!-- Left Column: Details & Work Logs -->
    <div style="display: flex; flex-direction: column; gap: 2rem;">
        
        <!-- Task Info Panel -->
        <div class="glass-panel">
            <h3 style="margin-bottom: 1rem; color: var(--secondary);">Task Objectives</h3>
            <p style="font-size: 1.05rem; margin-bottom: 2rem; white-space: pre-line;">{{ $task->description }}</p>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.5rem; border-top: 1px solid var(--panel-border); padding-top: 1.5rem;">
                <div>
                    <span class="form-label" style="font-size: 0.75rem;">Estimated Time</span>
                    <span style="font-weight: 600; font-size: 1rem;">{{ $task->estimated_hours }} Hours</span>
                </div>
                <div>
                    <span class="form-label" style="font-size: 0.75rem;">Created By</span>
                    <span style="font-weight: 600; font-size: 1rem;">{{ $task->creator->name }}</span>
                </div>
                <div>
                    <span class="form-label" style="font-size: 0.75rem;">Parent Project</span>
                    <a href="{{ route('projects.show', $task->project_id) }}" style="font-weight: 600; font-size: 1rem;">{{ $task->project->name }}</a>
                </div>
            </div>
        </div>

        <!-- Work Log System -->
        <div class="glass-panel">
            <h3 style="margin-bottom: 1.5rem; color: var(--primary);">Employee Work Logs</h3>

            <!-- Form: Employee Submit Log -->
            @if(Auth::user()->isEmployee() && $task->assignees()->where('users.id', Auth::id())->exists() && $task->status !== 'completed')
                <div style="background: rgba(255, 255, 255, 0.02); border: 1px solid var(--panel-border); padding: 1.5rem; border-radius: var(--radius-md); margin-bottom: 2rem;">
                    <h4 style="margin-bottom: 1rem;">Log Progress Hours</h4>
                    <form action="{{ route('work-logs.store', $task->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <div style="display: grid; grid-template-columns: 1fr; gap: 1rem; margin-bottom: 1rem;">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label" for="hours_worked">Hours Worked</label>
                                <input type="number" step="0.25" min="0.25" max="24" id="hours_worked" name="hours_worked" class="form-control" placeholder="e.g. 4.5" required>
                                @error('hours_worked')
                                    <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="description">Progress Description</label>
                            <textarea id="description" name="description" rows="3" class="form-control" placeholder="Describe the tasks completed, APIs developed, or blockers found..." required></textarea>
                            @error('description')
                                <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="attachment">Attachment (Optional, Max 5MB)</label>
                            <input type="file" id="attachment" name="attachment" class="form-control">
                            @error('attachment')
                                <span style="color: #ef4444; font-size: 0.8rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%;">Submit Work Log</button>
                    </form>
                </div>
            @endif

            <!-- Log Thread List -->
            <div style="display: flex; flex-direction: column; gap: 2rem;">
                @forelse($task->workLogs as $log)
                    <div style="border: 1px solid var(--panel-border); border-radius: var(--radius-md); padding: 1.5rem; background: rgba(255,255,255,0.01);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; border-bottom: 1px solid var(--panel-border); padding-bottom: 0.5rem;">
                            <div>
                                <strong style="font-size: 1rem; color: var(--secondary);">{{ $log->user->name }}</strong>
                                <span style="font-size: 0.8rem; color: var(--text-secondary); margin-left: 0.5rem;">logged {{ $log->hours_worked }} Hours</span>
                            </div>
                            <span style="font-size: 0.8rem; color: var(--text-muted);">{{ $log->created_at->format('d M, Y g:i A') }} ({{ $log->created_at->diffForHumans() }})</span>
                        </div>
                        <p style="white-space: pre-line; margin-bottom: 1rem; font-size: 0.95rem;">{{ $log->description }}</p>
                        
                        @if($log->attachment_path)
                            <div style="margin-bottom: 1.5rem; background: rgba(255,255,255,0.03); padding: 0.5rem 1rem; border-radius: var(--radius-sm); display: inline-flex; align-items: center; gap: 0.5rem; border: 1px solid var(--panel-border);">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                                <a href="{{ asset('storage/' . $log->attachment_path) }}" target="_blank" style="font-size: 0.85rem; font-weight: 500;">
                                    View Attached File
                                </a>
                            </div>
                        @endif

                        <!-- Replies Thread -->
                        @foreach($log->replies as $reply)
                            <div style="margin-left: 2rem; margin-top: 1rem; padding: 1rem; border-left: 3px solid var(--primary); background: rgba(168, 85, 247, 0.04); border-radius: 0 var(--radius-md) var(--radius-md) 0;">
                                <div style="display: flex; justify-content: space-between; font-size: 0.8rem; color: var(--text-secondary); margin-bottom: 0.5rem; border-bottom: 1px solid rgba(255,255,255,0.03); padding-bottom: 0.25rem;">
                                    <strong>{{ $reply->user->name }} (Manager)</strong>
                                    <span>{{ $reply->created_at->format('d M, g:i A') }}</span>
                                </div>
                                <p style="font-size: 0.9rem; color: var(--text-primary);">{{ $reply->reply }}</p>
                            </div>
                        @endforeach

                        <!-- Form: PM Reply to Log -->
                        @if((Auth::user()->isAdmin() || (Auth::user()->isManager() && $task->project->manager_id === Auth::id())) && $task->status !== 'completed')
                            <div style="margin-top: 1rem; margin-left: 2rem; border-top: 1px solid rgba(255,255,255,0.05); padding-top: 1rem;">
                                <form action="{{ route('work-logs.reply', $log->id) }}" method="POST" style="display: flex; gap: 0.5rem; align-items: flex-end;">
                                    @csrf
                                    <div style="flex-grow: 1;">
                                        <input type="text" name="reply" class="form-control" style="padding: 0.6rem 0.85rem; font-size: 0.85rem;" placeholder="Reply to this progress log..." required>
                                    </div>
                                    <button type="submit" class="btn btn-primary" style="padding: 0.6rem 1rem; font-size: 0.85rem; border-radius: var(--radius-md);">Reply</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <p style="color: var(--text-muted); text-align: center; padding: 2rem 0;">No progress logs logged on this task.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Right Column: Metadata & History Timeline -->
    <div style="display: flex; flex-direction: column; gap: 2rem;">
        
        <!-- Task Status Details -->
        <div class="glass-panel">
            <h3 style="margin-bottom: 1.5rem; color: var(--primary);">Task Status</h3>
            
            <div style="margin-bottom: 1.25rem;">
                <span class="form-label" style="font-size: 0.75rem;">Status</span>
                <span class="badge badge-status-{{ $task->status }}" style="font-size: 0.9rem; padding: 0.4rem 1rem;">{{ $task->status }}</span>
            </div>

            <div style="margin-bottom: 1.25rem; border-top: 1px solid var(--panel-border); padding-top: 1rem;">
                <span class="form-label" style="font-size: 0.75rem;">Priority</span>
                <span class="badge badge-priority-{{ $task->priority }}" style="font-size: 0.9rem; padding: 0.4rem 1rem;">{{ $task->priority }}</span>
            </div>

            <div style="margin-bottom: 1.25rem; border-top: 1px solid var(--panel-border); padding-top: 1rem;">
                <span class="form-label" style="font-size: 0.75rem;">Deadline</span>
                <p style="font-size: 0.95rem; font-weight: 600; {{ $task->isOverdue() ? 'color: var(--status-blocked);' : '' }}">
                    {{ $task->deadline->format('d M Y') }}<br>
                    <span style="font-size: 0.8rem; font-weight: 500; color: var(--text-secondary);">
                        {{ $task->deadline->format('g:i A') }} ({{ $task->deadline->diffForHumans() }})
                    </span>
                </p>
            </div>

            <div style="border-top: 1px solid var(--panel-border); padding-top: 1rem;">
                <span class="form-label" style="font-size: 0.75rem;">Assigned Employees</span>
                @forelse($task->assignees as $assignee)
                    <div style="font-weight: 600; font-size: 1rem; margin-top: 0.25rem;">{{ $assignee->name }}</div>
                    <div style="font-size: 0.8rem; color: var(--text-secondary);">{{ $assignee->email }}</div>
                @empty
                    <div style="font-style: italic; color: var(--text-muted);">Unassigned</div>
                @endforelse
            </div>
        </div>

        <!-- Task Timeline History -->
        <div class="glass-panel">
            <h3 style="margin-bottom: 1rem; color: var(--accent);">Task History</h3>
            <div class="timeline">
                @forelse($timeline as $event)
                    <div class="timeline-item">
                        <div class="timeline-marker 
                            @if(str_contains($event->action, 'created')) created @endif
                            @if(str_contains($event->action, 'updated')) updated @endif
                            @if(str_contains($event->action, 'assigned')) assigned @endif
                        "></div>
                        <div class="timeline-content">
                            <strong style="color: var(--text-primary); font-size: 0.85rem;">{{ $event->user ? $event->user->name : 'System' }}</strong>
                            <span style="color: var(--text-secondary); font-size: 0.8rem; display: block; margin-top: 0.1rem;">
                                {{ str_replace('task_', '', $event->action) }}
                            </span>
                            
                            @if($event->action === 'task_updated' && is_array($event->previous_value))
                                @foreach($event->new_value as $key => $val)
                                    <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.25rem;">
                                        Changed <strong>{{ $key }}</strong> to <span style="color: var(--secondary);">"{{ $val }}"</span>
                                    </div>
                                @endforeach
                            @endif

                            @if($event->action === 'task_assigned' && is_array($event->new_value))
                                <div style="font-size: 0.75rem; color: var(--text-secondary); margin-top: 0.25rem;">
                                    Assigned to <span style="color: var(--accent);">"{{ $event->new_value['assigned_to'] ?? 'Employee' }}"</span>
                                </div>
                            @endif

                            <span class="timeline-time">{{ $event->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                @empty
                    <p style="color: var(--text-muted); font-size: 0.85rem; text-align: center;">No history logs recorded.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
