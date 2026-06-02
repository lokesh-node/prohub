<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return $this->adminDashboard();
        } elseif ($user->isManager()) {
            return $this->managerDashboard($user);
        } else {
            return $this->employeeDashboard($user);
        }
    }

    protected function adminDashboard()
    {
        $totalProjects = Project::count();
        $totalTasks = Task::count();
        $activeEmployees = User::whereHas('role', function ($query) {
            $query->where('slug', 'employee');
        })->count();

        $completedTasks = Task::where('status', 'completed')->count();
        $overdueTasks = Task::where('status', '!=', 'completed')
            ->where('deadline', '<', Carbon::now())
            ->count();

        // Projects progress for charts
        $projects = Project::withCount('tasks')->get();
        $chartData = [
            'labels' => $projects->pluck('name')->toArray(),
            'completion' => $projects->map(fn($p) => $p->completion_percentage)->toArray()
        ];

        // Recent audit logs
        $recentLogs = AuditLog::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(8)
            ->get();

        return view('dashboard.admin', compact(
            'totalProjects',
            'totalTasks',
            'activeEmployees',
            'overdueTasks',
            'completedTasks',
            'chartData',
            'recentLogs'
        ));
    }

    protected function managerDashboard($user)
    {
        $managedProjects = Project::where('manager_id', $user->id)->get();
        $managedProjectIds = $managedProjects->pluck('id');

        $activeTasks = Task::whereIn('project_id', $managedProjectIds)
            ->where('status', '!=', 'completed')
            ->count();

        $upcomingDeadlines = Task::whereIn('project_id', $managedProjectIds)
            ->where('status', '!=', 'completed')
            ->whereBetween('deadline', [Carbon::now(), Carbon::now()->addDays(2)])
            ->get();

        // Employee productivity overview (Total logged hours by employees in this manager's projects)
        $employeeStats = User::whereHas('role', function($q) {
                $q->where('slug', 'employee');
            })
            ->whereHas('assignedTasks', function($q) use ($managedProjectIds) {
                $q->whereIn('project_id', $managedProjectIds);
            })
            ->get()
            ->map(function($employee) use ($managedProjectIds) {
                $hours = WorkLog::where('user_id', $employee->id)
                    ->whereHas('task', function($q) use ($managedProjectIds) {
                        $q->whereIn('project_id', $managedProjectIds);
                    })
                    ->sum('hours_worked');
                
                return [
                    'name' => $employee->name,
                    'hours' => $hours
                ];
            })
            ->filter(fn($stat) => $stat['hours'] > 0)
            ->values();

        $chartData = [
            'labels' => $employeeStats->pluck('name')->toArray(),
            'hours' => $employeeStats->pluck('hours')->toArray()
        ];

        return view('dashboard.manager', compact(
            'managedProjects',
            'activeTasks',
            'upcomingDeadlines',
            'chartData'
        ));
    }

    protected function employeeDashboard($user)
    {
        $assignedTasks = $user->assignedTasks;
        
        $assignedCount = $assignedTasks->count();
        $completedCount = $assignedTasks->where('status', 'completed')->count();

        $dueSoon = $assignedTasks->where('status', '!=', 'completed')
            ->filter(function($task) {
                return $task->deadline->isFuture() && $task->deadline->diffInHours(Carbon::now()) <= 48;
            });

        // Recent work logs of this user
        $recentLogs = WorkLog::where('user_id', $user->id)
            ->with(['task', 'replies.user'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return view('dashboard.employee', compact(
            'assignedCount',
            'completedCount',
            'dueSoon',
            'recentLogs'
        ));
    }
}
