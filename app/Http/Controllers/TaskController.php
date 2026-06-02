<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class TaskController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $user = Auth::user();
        $filters = $request->only(['status', 'priority', 'employee_id', 'deadline_start', 'deadline_end', 'search']);

        $query = Task::filter($filters)->with(['project', 'assignees']);

        if ($user->isManager()) {
            $query->whereHas('project', function ($q) use ($user) {
                $q->where('manager_id', $user->id);
            });
        } elseif ($user->isEmployee()) {
            $query->whereHas('assignees', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            });
        }

        $tasks = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        // Fetch filter dropdown options
        $employees = User::whereHas('role', fn($q) => $q->where('slug', 'employee'))->get();

        return view('tasks.index', compact('tasks', 'employees'));
    }

    public function create(Request $request)
    {
        $user = Auth::user();
        
        // Get allowed projects
        $projects = Project::query();
        if ($user->isManager()) {
            $projects->where('manager_id', $user->id);
        }
        $projects = $projects->get();

        // Select the pre-selected project if provided in query string
        $selectedProjectId = $request->query('project_id');

        $employees = User::whereHas('role', fn($q) => $q->where('slug', 'employee'))->get();

        return view('tasks.create', compact('projects', 'employees', 'selectedProjectId'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => 'required|string|in:low,medium,high,critical',
            'status' => 'required|string|in:todo,in_progress,in_review,completed,blocked',
            'deadline' => 'required|date_format:Y-m-d\TH:i',
            'project_id' => 'required|exists:projects,id',
            'estimated_hours' => 'required|numeric|min:0',
            'employee_id' => 'nullable|exists:users,id',
        ]);

        $this->authorize('create', [Task::class, $validated['project_id']]);

        $task = Task::create([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'priority' => $validated['priority'],
            'status' => $validated['status'],
            'deadline' => $validated['deadline'],
            'project_id' => $validated['project_id'],
            'estimated_hours' => $validated['estimated_hours'],
            'created_by' => $user->id,
        ]);

        if (!empty($validated['employee_id'])) {
            $task->assignees()->attach($validated['employee_id']);
            
            // Log manual task assignment in audit log
            $assignedEmployee = User::find($validated['employee_id']);
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'task_assigned',
                'entity_type' => 'Task',
                'entity_id' => $task->id,
                'new_value' => json_encode(['assigned_to' => $assignedEmployee->name]),
            ]);
        }

        return redirect()->route('tasks.index')->with('success', 'Task created successfully.');
    }

    public function show(Task $task)
    {
        $this->authorize('view', $task);

        $task->load(['project', 'assignees', 'creator', 'workLogs.user', 'workLogs.replies.user']);

        // Fetch task history/timeline from audit logs relating to this task
        $timeline = AuditLog::where('entity_type', 'Task')
            ->where('entity_id', $task->id)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('tasks.show', compact('task', 'timeline'));
    }

    public function edit(Task $task)
    {
        $this->authorize('update', $task);

        $user = Auth::user();
        
        $projects = Project::query();
        if ($user->isManager()) {
            $projects->where('manager_id', $user->id);
        }
        $projects = $projects->get();

        $employees = User::whereHas('role', fn($q) => $q->where('slug', 'employee'))->get();
        $currentAssigneeId = $task->assignees()->first()?->id;

        return view('tasks.edit', compact('task', 'projects', 'employees', 'currentAssigneeId'));
    }

    public function update(Request $request, Task $task)
    {
        $this->authorize('update', $task);
        $user = Auth::user();

        if ($user->isEmployee()) {
            // Employee can ONLY update status
            $validated = $request->validate([
                'status' => 'required|string|in:todo,in_progress,in_review,completed,blocked',
            ]);

            $task->update([
                'status' => $validated['status'],
            ]);

            return redirect()->route('tasks.show', $task->id)->with('success', 'Task status updated.');
        }

        // Manager / Admin update
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => 'required|string|in:low,medium,high,critical',
            'status' => 'required|string|in:todo,in_progress,in_review,completed,blocked',
            'deadline' => 'required|date_format:Y-m-d\TH:i',
            'project_id' => 'required|exists:projects,id',
            'estimated_hours' => 'required|numeric|min:0',
            'employee_id' => 'nullable|exists:users,id',
        ]);

        $task->update([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'priority' => $validated['priority'],
            'status' => $validated['status'],
            'deadline' => $validated['deadline'],
            'project_id' => $validated['project_id'],
            'estimated_hours' => $validated['estimated_hours'],
        ]);

        // Update task assignees (single assignee workflow)
        $currentAssigneeId = $task->assignees()->first()?->id;
        if ($validated['employee_id'] != $currentAssigneeId) {
            $task->assignees()->detach();
            if (!empty($validated['employee_id'])) {
                $task->assignees()->attach($validated['employee_id']);
                
                $assignedEmployee = User::find($validated['employee_id']);
                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'task_assigned',
                    'entity_type' => 'Task',
                    'entity_id' => $task->id,
                    'new_value' => json_encode(['assigned_to' => $assignedEmployee->name]),
                ]);
            }
        }

        return redirect()->route('tasks.index')->with('success', 'Task updated successfully.');
    }

    public function destroy(Task $task)
    {
        $this->authorize('delete', $task);

        $task->delete();

        return redirect()->route('tasks.index')->with('success', 'Task deleted successfully.');
    }

    public function kanban()
    {
        $user = Auth::user();
        $query = Task::with(['project', 'assignees']);

        if ($user->isManager()) {
            $query->whereHas('project', function ($q) use ($user) {
                $q->where('manager_id', $user->id);
            });
        } elseif ($user->isEmployee()) {
            $query->whereHas('assignees', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            });
        }

        $tasks = $query->get();

        // Group tasks by status
        $board = [
            'todo' => $tasks->where('status', 'todo'),
            'in_progress' => $tasks->where('status', 'in_progress'),
            'in_review' => $tasks->where('status', 'in_review'),
            'completed' => $tasks->where('status', 'completed'),
            'blocked' => $tasks->where('status', 'blocked'),
        ];

        return view('tasks.kanban', compact('board'));
    }

    public function updateStatusAjax(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'status' => 'required|string|in:todo,in_progress,in_review,completed,blocked',
        ]);

        $oldStatus = $task->status;
        $task->update([
            'status' => $validated['status']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status updated successfully.',
            'old_status' => $oldStatus,
            'new_status' => $task->status
        ]);
    }
}
