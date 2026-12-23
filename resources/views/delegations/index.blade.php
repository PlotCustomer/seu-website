@extends('layouts.app')

@section('title', 'Delegations')
@section('heading', 'Delegated authority')

@section('content')
<div class="stack">
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Your effective authority</h2>
                <p class="muted" style="margin: 0;">You can delegate only a role you directly hold, within a scope no broader than your own.</p>
            </div>
        </div>
        <div class="tag-list">
            @forelse ($effectiveAuthorities as $authority)
                <span class="badge badge-teal">
                    {{ $authority['role'] }} · {{ $authority['scope_type'] }}{{ $authority['scope_value'] ? ': '.$authority['scope_value'] : '' }}
                    ({{ $authority['source'] }})
                </span>
            @empty
                <span class="muted">No authority available to delegate.</span>
            @endforelse
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Create a delegation</h2>
                <p class="muted" style="margin: 0;">Grant another user one of your roles for a defined scope and period. Every delegation is audited.</p>
            </div>
        </div>

        @if ($myRoles->isEmpty())
            <div class="empty">You have no directly assigned roles to delegate.</div>
        @else
            <form method="POST" action="{{ route('delegations.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="field">
                        <label for="role_id">Role to delegate</label>
                        <select id="role_id" name="role_id" required>
                            @foreach ($myRoles as $role)
                                <option value="{{ $role->id }}" @selected(old('role_id') == $role->id)>
                                    {{ $role->name }} · {{ $role->pivot->scope_type }}{{ $role->pivot->scope_value ? ': '.$role->pivot->scope_value : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="delegatee_id">Delegate to</label>
                        <select id="delegatee_id" name="delegatee_id" required>
                            <option value="">Select a user</option>
                            @foreach ($users as $candidate)
                                @if ($candidate->id !== auth()->id())
                                    <option value="{{ $candidate->id }}" @selected(old('delegatee_id') == $candidate->id)>
                                        {{ $candidate->name }} ({{ $candidate->roles->pluck('name')->join(', ') ?: 'No role' }})
                                    </option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="scope_type">Scope type</label>
                        <select id="scope_type" name="scope_type" required>
                            @foreach (['institution' => 'Institution-wide', 'faculty' => 'Faculty', 'department' => 'Department'] as $key => $label)
                                <option value="{{ $key }}" @selected(old('scope_type', 'department') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="scope_value">Scope value</label>
                        <input id="scope_value" type="text" name="scope_value" value="{{ old('scope_value') }}" placeholder="Faculty or department name">
                        <span class="hint">Leave blank for institution-wide scope.</span>
                    </div>
                    <div class="field">
                        <label for="starts_at">Starts on</label>
                        <input id="starts_at" type="date" name="starts_at" value="{{ old('starts_at', now()->toDateString()) }}" required>
                    </div>
                    <div class="field">
                        <label for="ends_at">Ends on (optional)</label>
                        <input id="ends_at" type="date" name="ends_at" value="{{ old('ends_at') }}">
                    </div>
                    <div class="field full">
                        <label for="reason">Reason for delegation</label>
                        <textarea id="reason" name="reason" rows="2" placeholder="e.g. Cover during leave or moderation period.">{{ old('reason') }}</textarea>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Delegate authority</button>
                </div>
            </form>
        @endif
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Delegation register</h2>
                <p class="muted" style="margin: 0;">Delegations you granted, received, or oversee as Vice Chancellor.</p>
            </div>
        </div>

        @if ($delegations->isEmpty())
            <div class="empty">No delegations recorded yet.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Role &amp; scope</th><th>From</th><th>To</th><th>Period</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($delegations as $delegation)
                            @php $active = $delegation->isCurrentlyActive(); @endphp
                            <tr>
                                <td>
                                    <span class="cell-title">{{ $delegation->role->name }}</span>
                                    <span class="cell-sub">{{ $delegation->scope_type }}{{ $delegation->scope_value ? ': '.$delegation->scope_value : '' }}</span>
                                </td>
                                <td>{{ $delegation->delegator->name }}</td>
                                <td>{{ $delegation->delegatee->name }}</td>
                                <td>
                                    {{ $delegation->starts_at->format('d M Y') }}
                                    <span class="cell-sub">to {{ $delegation->ends_at?->format('d M Y') ?? 'no end date' }}</span>
                                </td>
                                <td>
                                    <span class="badge badge-{{ $active ? 'success' : 'neutral' }}">{{ $active ? 'Active' : ($delegation->revoked_at ? 'Revoked' : 'Inactive') }}</span>
                                </td>
                                <td class="text-right">
                                    @if ($delegation->active && ($delegation->delegator_id === auth()->id() || auth()->user()->roles->contains('name', 'Vice Chancellor')))
                                        <form method="POST" action="{{ route('delegations.revoke', $delegation) }}" onsubmit="return confirm('Revoke this delegation?');">
                                            @csrf
                                            <button type="submit" class="btn btn-danger-outline btn-small">Revoke</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
