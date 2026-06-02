@extends('layouts.app')

@section('title', 'Kanban Board')

@section('content')
<div class="header-action-bar">
    <div>
        <h1 class="page-title">Kanban Board</h1>
        <p class="page-subtitle">Drag and drop cards between status lanes to update task progress.</p>
    </div>
    <div>
        <a href="{{ route('tasks.index') }}" class="btn btn-secondary">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
            List View
        </a>
    </div>
</div>

<div class="kanban-board">
    <!-- 1. To Do -->
    <div class="kanban-column">
        <div class="kanban-column-header">
            <span class="kanban-column-title" style="color: var(--text-secondary);">
                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: var(--status-todo);"></span>
                To Do
            </span>
            <span id="todo-count" class="kanban-column-count">{{ $board['todo']->count() }}</span>
        </div>
        <div id="todo-tasks" class="kanban-tasks-list">
            @foreach($board['todo'] as $task)
                @include('tasks.partials.kanban-card', ['task' => $task])
            @endforeach
        </div>
    </div>

    <!-- 2. In Progress -->
    <div class="kanban-column">
        <div class="kanban-column-header">
            <span class="kanban-column-title" style="color: #60a5fa;">
                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: var(--status-progress);"></span>
                In Progress
            </span>
            <span id="in_progress-count" class="kanban-column-count">{{ $board['in_progress']->count() }}</span>
        </div>
        <div id="in_progress-tasks" class="kanban-tasks-list">
            @foreach($board['in_progress'] as $task)
                @include('tasks.partials.kanban-card', ['task' => $task])
            @endforeach
        </div>
    </div>

    <!-- 3. In Review -->
    <div class="kanban-column">
        <div class="kanban-column-header">
            <span class="kanban-column-title" style="color: #fbbf24;">
                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: var(--status-review);"></span>
                In Review
            </span>
            <span id="in_review-count" class="kanban-column-count">{{ $board['in_review']->count() }}</span>
        </div>
        <div id="in_review-tasks" class="kanban-tasks-list">
            @foreach($board['in_review'] as $task)
                @include('tasks.partials.kanban-card', ['task' => $task])
            @endforeach
        </div>
    </div>

    <!-- 4. Completed -->
    <div class="kanban-column">
        <div class="kanban-column-header">
            <span class="kanban-column-title" style="color: #34d399;">
                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: var(--status-completed);"></span>
                Completed
            </span>
            <span id="completed-count" class="kanban-column-count">{{ $board['completed']->count() }}</span>
        </div>
        <div id="completed-tasks" class="kanban-tasks-list">
            @foreach($board['completed'] as $task)
                @include('tasks.partials.kanban-card', ['task' => $task])
            @endforeach
        </div>
    </div>

    <!-- 5. Blocked -->
    <div class="kanban-column">
        <div class="kanban-column-header">
            <span class="kanban-column-title" style="color: #fca5a5;">
                <span style="display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: var(--status-blocked);"></span>
                Blocked
            </span>
            <span id="blocked-count" class="kanban-column-count">{{ $board['blocked']->count() }}</span>
        </div>
        <div id="blocked-tasks" class="kanban-tasks-list">
            @foreach($board['blocked'] as $task)
                @include('tasks.partials.kanban-card', ['task' => $task])
            @endforeach
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const statuses = ['todo', 'in_progress', 'in_review', 'completed', 'blocked'];
        
        statuses.forEach(status => {
            const listEl = document.getElementById(status + '-tasks');
            if (listEl) {
                new Sortable(listEl, {
                    group: 'shared-kanban',
                    animation: 200,
                    ghostClass: 'kanban-card-ghost',
                    onEnd: function(evt) {
                        const cardEl = evt.item;
                        const taskId = cardEl.getAttribute('data-id');
                        const targetStatus = evt.to.id.replace('-tasks', '');
                        
                        updateTaskStatus(taskId, targetStatus);
                    }
                });
            }
        });

        function updateTaskStatus(taskId, status) {
            fetch(`/tasks/${taskId}/status-ajax`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ status: status })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateCounters();
                } else {
                    alert('Action unauthorized or error occurred.');
                    window.location.reload();
                }
            })
            .catch(err => {
                console.error(err);
                alert('Connection error updating status.');
                window.location.reload();
            });
        }

        function updateCounters() {
            statuses.forEach(status => {
                const listEl = document.getElementById(status + '-tasks');
                const countEl = document.getElementById(status + '-count');
                if (listEl && countEl) {
                    countEl.textContent = listEl.children.length;
                }
            });
        }
    });
</script>

<style>
    .kanban-card-ghost {
        opacity: 0.4;
        background: rgba(168, 85, 247, 0.1) !important;
        border: 2px dashed var(--primary) !important;
    }
</style>
@endsection
