@extends('layouts.app')

@section('title', 'Users Management')

@section('content')
<div class="header-action-bar">
    <div>
        <h1 class="page-title">Users Management</h1>
        <p class="page-subtitle">Add new members, update user details, and assign system roles.</p>
    </div>
    <div>
        <a href="{{ route('users.create') }}" class="btn btn-primary">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Create User
        </a>
    </div>
</div>

<div class="glass-panel">
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email Address</th>
                    <th>System Role</th>
                    <th>Joined At</th>
                    <th style="text-align: right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                    <tr>
                        <td>
                            <strong style="font-size: 1.05rem;">{{ $u->name }}</strong>
                        </td>
                        <td>{{ $u->email }}</td>
                        <td>
                            <span class="badge" style="
                                @if($u->isAdmin()) background: rgba(168,85,247,0.15); color: #c084fc; border-color: rgba(168,85,247,0.3); @endif
                                @if($u->isManager()) background: rgba(6,182,212,0.15); color: #22d3ee; border-color: rgba(6,182,212,0.3); @endif
                                @if($u->isEmployee()) background: rgba(16,185,129,0.15); color: #34d399; border-color: rgba(16,185,129,0.3); @endif
                            ">
                                {{ $u->role->name }}
                            </span>
                        </td>
                        <td>{{ $u->created_at->format('d M Y') }}</td>
                        <td style="text-align: right;">
                            <div style="display: inline-flex; gap: 0.5rem;">
                                <a href="{{ route('users.edit', $u->id) }}" class="btn btn-secondary" style="padding: 0.4rem 0.8rem; font-size: 0.8rem; border-color: rgba(168,85,247,0.3); color: var(--primary);">Edit</a>
                                @if($u->id !== Auth::id())
                                    <form action="{{ route('users.destroy', $u->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this user? This will remove all their tasks, assignments, and audit data.')" style="display: inline;">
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
                        <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 3rem 0;">No users found in database.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    <div style="margin-top: 1.5rem;">
        {{ $users->links() }}
    </div>
</div>
@endsection
