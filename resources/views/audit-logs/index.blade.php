@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
<div class="header-action-bar">
    <div>
        <h1 class="page-title">System Audit Logs</h1>
        <p class="page-subtitle">Track all user events, logins, modifications, and updates chronologically.</p>
    </div>
</div>

<!-- Filters Panel -->
<div class="glass-panel">
    <form action="{{ route('audit-logs.index') }}" method="GET" class="filters-panel">
        <div>
            <label class="form-label" for="user_id">User</label>
            <select id="user_id" name="user_id" class="form-control">
                <option value="">All Users</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label" for="action">Action</label>
            <input type="text" id="action" name="action" class="form-control" placeholder="e.g. project_created" value="{{ request('action') }}">
        </div>
        <div>
            <label class="form-label" for="date_start">Date From</label>
            <input type="date" id="date_start" name="date_start" class="form-control" value="{{ request('date_start') }}">
        </div>
        <div>
            <label class="form-label" for="date_end">Date To</label>
            <input type="date" id="date_end" name="date_end" class="form-control" value="{{ request('date_end') }}">
        </div>
        <div style="display: flex; gap: 0.5rem;">
            <a href="{{ route('audit-logs.index') }}" class="btn btn-secondary" style="padding: 0.85rem 1rem;">Reset</a>
            <button type="submit" class="btn btn-primary" style="padding: 0.85rem 1.5rem;">Filter</button>
        </div>
    </form>
</div>

<!-- Audit Logs List -->
<div class="glass-panel">
    <div class="table-responsive">
        <table class="custom-table">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Entity Type / ID</th>
                    <th>Modifications (Previous vs New)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td style="white-space: nowrap; font-size: 0.85rem;">
                            {{ $log->created_at->format('d M Y, g:i A') }}<br>
                            <span style="color: var(--text-muted);">{{ $log->created_at->diffForHumans() }}</span>
                        </td>
                        <td>
                            @if($log->user)
                                <strong>{{ $log->user->name }}</strong><br>
                                <span style="font-size: 0.75rem; color: var(--text-secondary);">{{ $log->user->role->name }}</span>
                            @else
                                <span style="color: var(--text-muted); font-style: italic;">System</span>
                            @endif
                        </td>
                        <td>
                            <code style="background: rgba(168,85,247,0.1); padding: 0.2rem 0.5rem; border-radius: 4px; color: var(--primary); font-weight: 600;">
                                {{ $log->action }}
                            </code>
                        </td>
                        <td>
                            @if($log->entity_type)
                                <span style="font-weight: 500;">{{ $log->entity_type }}</span>
                                <span style="color: var(--text-muted);">#{{ $log->entity_id }}</span>
                            @else
                                <span style="color: var(--text-muted); font-style: italic;">N/A</span>
                            @endif
                        </td>
                        <td>
                            @if(!empty($log->previous_value) || !empty($log->new_value))
                                @php
                                    $prev = is_array($log->previous_value) ? $log->previous_value : json_decode($log->previous_value, true);
                                    $newVal = is_array($log->new_value) ? $log->new_value : json_decode($log->new_value, true);
                                @endphp
                                
                                <div class="audit-changes-grid">
                                    <div class="change-column">
                                        <span class="change-label">Previous Value:</span>
                                        <div class="change-value old">
                                            @if(!empty($prev))
                                                @foreach($prev as $key => $val)
                                                    @if(is_array($val))
                                                        <strong>{{ $key }}:</strong> {{ json_encode($val) }}<br>
                                                    @else
                                                        <strong>{{ $key }}:</strong> {{ $val }}<br>
                                                    @endif
                                                @endforeach
                                            @else
                                                <span style="font-style: italic;">None</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="change-column">
                                        <span class="change-label">New Value:</span>
                                        <div class="change-value new">
                                            @if(!empty($newVal))
                                                @foreach($newVal as $key => $val)
                                                    @if(is_array($val))
                                                        <strong>{{ $key }}:</strong> {{ json_encode($val) }}<br>
                                                    @else
                                                        <strong>{{ $key }}:</strong> {{ $val }}<br>
                                                    @endif
                                                @endforeach
                                            @else
                                                <span style="font-style: italic;">None</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @else
                                <span style="color: var(--text-muted); font-style: italic;">No value logs recorded</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; color: var(--text-muted); padding: 3rem 0;">No audit logs found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top: 1.5rem;">
        {{ $logs->links() }}
    </div>
</div>
@endsection
