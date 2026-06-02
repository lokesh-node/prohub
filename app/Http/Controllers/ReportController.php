<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        // 1. Project Reports Data
        $projectsQuery = Project::with(['tasks', 'manager']);
        if ($user->isManager()) {
            $projectsQuery->where('manager_id', $user->id);
        }
        $projects = $projectsQuery->get();

        $projectReports = $projects->map(function ($project) {
            $totalTasks = $project->tasks->count();
            $completedTasks = $project->tasks->where('status', 'completed')->count();
            $pendingTasks = $totalTasks - $completedTasks;
            $completionRate = $project->completion_percentage;
            
            // Calculate total hours logged on this project's tasks
            $totalHoursLogged = 0;
            foreach ($project->tasks as $task) {
                $totalHoursLogged += $task->workLogs()->sum('hours_worked');
            }

            return [
                'project' => $project,
                'total_tasks' => $totalTasks,
                'completed_tasks' => $completedTasks,
                'pending_tasks' => $pendingTasks,
                'completion_rate' => $completionRate,
                'total_hours_logged' => $totalHoursLogged,
            ];
        });

        // 2. Employee Reports Data
        // Employees are users with the 'employee' role
        $employeesQuery = User::whereHas('role', function ($query) {
            $query->where('slug', 'employee');
        });

        if ($user->isManager()) {
            // PMs can only see reports for employees assigned to tasks in their projects
            $employeesQuery->whereHas('assignedTasks.project', function ($query) use ($user) {
                $query->where('manager_id', $user->id);
            });
        }

        $employees = $employeesQuery->get();

        $employeeReports = $employees->map(function ($employee) use ($user) {
            // Tasks query depending on user role
            $tasksQuery = $employee->assignedTasks();
            if ($user->isManager()) {
                $tasksQuery->whereHas('project', function ($q) use ($user) {
                    $q->where('manager_id', $user->id);
                });
            }
            $assignedTasks = $tasksQuery->get();
            
            $totalAssigned = $assignedTasks->count();
            $completedTasks = $assignedTasks->where('status', 'completed');
            $completedCount = $completedTasks->count();

            // Calculate total logged hours on these tasks by this employee
            $loggedHours = $employee->workLogs()
                ->whereIn('task_id', $assignedTasks->pluck('id'))
                ->sum('hours_worked');

            // Calculate average completion time in hours
            $totalHoursDiff = 0;
            $completedTasksCount = 0;
            foreach ($completedTasks as $task) {
                if ($task->created_at && $task->updated_at) {
                    $totalHoursDiff += $task->created_at->diffInHours($task->updated_at);
                    $completedTasksCount++;
                }
            }
            
            $avgCompletionTime = $completedTasksCount > 0 
                ? round($totalHoursDiff / $completedTasksCount, 1) 
                : 0;

            return [
                'employee' => $employee,
                'assigned_tasks' => $totalAssigned,
                'completed_tasks' => $completedCount,
                'avg_completion_time' => $avgCompletionTime,
                'total_logged_hours' => $loggedHours,
            ];
        });

        return view('reports.index', compact('projectReports', 'employeeReports'));
    }
}
