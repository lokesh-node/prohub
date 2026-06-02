<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class ProjectController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request)
    {
        $user = Auth::user();
        $filters = $request->only(['status', 'manager_id', 'start_date', 'end_date', 'search']);

        $query = Project::filter($filters)->with(['manager', 'tasks']);

        if ($user->isManager()) {
            $query->where('manager_id', $user->id);
        } elseif ($user->isEmployee()) {
            // Employee can only view projects where they have assigned tasks
            $query->whereHas('tasks.assignees', function ($q) use ($user) {
                $q->where('users.id', $user->id);
            });
        }

        $projects = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();
        
        // Fetch managers for filter dropdown (if Admin)
        $managers = [];
        if ($user->isAdmin()) {
            $managers = User::whereHas('role', fn($q) => $q->where('slug', 'manager'))->get();
        }

        return view('projects.index', compact('projects', 'managers'));
    }

    public function create()
    {
        $this->authorize('create', Project::class);

        $managers = User::whereHas('role', fn($q) => $q->where('slug', 'manager'))->get();
        return view('projects.create', compact('managers'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Project::class);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'required|string|in:planning,active,completed,archived',
            'manager_id' => 'required|exists:users,id',
        ]);

        Project::create($validated);

        return redirect()->route('projects.index')->with('success', 'Project created successfully.');
    }

    public function show(Project $project)
    {
        $this->authorize('view', $project);

        $project->load(['manager', 'tasks.assignees']);
        return view('projects.show', compact('project'));
    }

    public function edit(Project $project)
    {
        $this->authorize('update', $project);

        $managers = User::whereHas('role', fn($q) => $q->where('slug', 'manager'))->get();
        return view('projects.edit', compact('project', 'managers'));
    }

    public function update(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'required|string|in:planning,active,completed,archived',
            'manager_id' => 'required|exists:users,id',
        ]);

        $project->update($validated);

        return redirect()->route('projects.index')->with('success', 'Project updated successfully.');
    }

    public function destroy(Project $project)
    {
        $this->authorize('delete', $project);

        $project->delete();

        return redirect()->route('projects.index')->with('success', 'Project deleted successfully.');
    }
}
