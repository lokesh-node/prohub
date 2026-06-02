@extends('layouts.app')

@section('title', 'Projects')

@section('content')
<div class="header-action-bar">
    <div>
        <h1 class="page-title">Projects</h1>
        <p class="page-subtitle">Track and manage organizational projects.</p>
    </div>
    @if(Auth::user()->isAdmin())
        <div>
            <a href="{{ route('projects.create') }}" class="btn btn-primary">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Create Project
            </a>
        </div>
    @endif
</div>

<!-- Filters Panel -->
<div class="glass-panel">
    <form action="{{ route('projects.index') }}" method="GET" class="filters-panel">
        <div>
            <label class="form-label" for="search">Search</label>
            <input type="text" id="search" name="search" class="form-control" placeholder="Search name or desc..." value="{{ request('search') }}">
        </div>
        <div>
            <label class="form-label" for="status">Status</label>
            <select id="status" name="status" class="form-control">
                <option value="">All Statuses</option>
                <option value="planning" {{ request('status') === 'planning' ? 'selected' : '' }}>Planning</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                <option value="archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
            </select>
        </div>
        @if(Auth::user()->isAdmin())
            <div>
                <label class="form-label" for="manager_id">Project Manager</label>
                <select id="manager_id" name="manager_id" class="form-control">
                    <option value="">All Managers</option>
                    @foreach($managers as $manager)
                        <option value="{{ $manager->id }}" {{ request('manager_id') == $manager->id ? 'selected' : '' }}>{{ $manager->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div>
            <label class="form-label" for="start_date">Start Date From</label>
            <input type="date" id="start_date" name="start_date" class="form-control" value="{{ request('start_date') }}">
        </div>
        <div>
            <label class="form-label" for="end_date">End Date To</label>
            <input type="date" id="end_date" name="end_date" class="form-control" value="{{ request('end_date') }}">
        </div>
        <div style="display: flex; gap: 0.5rem;">
            <a href="{{ route('projects.index') }}" class="btn btn-secondary" style="padding: 0.85rem 1rem;">Reset</a>
            <button type="submit" class="btn btn-primary" style="padding: 0.85rem 1.5rem;">Filter</button>
        </div>
    </form>
</div>

<!-- Projects Table -->
<div class="glass-panel">
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Project Name</th>
                    <th>Manager</th>
                    <th>Timeline</th>
                    <th>Status</th>
                    <th>Progress</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($projects as $project)
                    <tr>
                        <td>
                            <a href="{{ route('projects.show', $project->id) }}" style="font-weight: 600; font-size: 1.05rem; display: block;">{{ $project->name }}</a>
                            <span style="font-size: 0.8rem; color: var(--text-secondary); display: block; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 0.1rem;">
                                {{ $project->description }}
                            </span>
                        </td>
                        <td>{{ $project->manager->name }}</td>
                        <td>
                            <span style="font-size: 0.85rem;">
                                {{ $project->start_date->format('d M Y') }} - {{ $project->end_date->format('d M Y') }}
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-status-{{ $project->status }}">{{ $project->status }}</span>
                        </td>
                        <td style="width: 180px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; margin-bottom: 0.25rem;">
                                <span>{{ $project->completion_percentage }}%</span>
                            </div>
                            <div class="progress-bar-container">
                                <div class="progress-bar-fill" style="width: {{ $project->completion_percentage }}%;"></div>
                            </div>
                        </td>
                        <td style="text-align: right;">
                            <div style="display: inline-flex; gap: 0.5rem;">
                                <a href="{{ route('projects.show', $project->id) }}" class="btn btn-secondary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem;">View</a>
                                @if(Auth::user()->isAdmin())
                                    <a href="{{ route('projects.edit', $project->id) }}" class="btn btn-secondary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem; border-color: rgba(168,85,247,0.3); color: var(--primary);">Edit</a>
                                    <form action="{{ route('projects.destroy', $project->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this project?')" style="display: inline;">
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
                        <td colspan="6" style="text-align: center; color: var(--text-muted); padding: 3rem 0;">No projects found matching the criteria.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <div style="margin-top: 1.5rem;">
        {{ $projects->links() }}
    </div>
</div>
@endsection
