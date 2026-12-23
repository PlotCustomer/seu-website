@extends('layouts.app')

@section('title', 'Team & roles')
@section('heading', 'Team & roles')

@section('content')
<div class="stack">
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Business roles in Content Management</h2>
                <p class="muted" style="margin: 0;">The eight SEU roles assigned to the Content Management function and their natural authority scope.</p>
            </div>
        </div>
        <div class="grid-4">
            @foreach ($roles as $role)
                <div class="content-card" style="cursor: default;">
                    <span class="badge badge-teal">{{ config('cms.roles.'.$role->name.'.scope', 'institution') }}</span>
                    <h3>{{ $role->name }}</h3>
                    <p style="margin-bottom: 0;">{{ $role->users_count }} {{ $role->users_count === 1 ? 'member' : 'members' }}</p>
                </div>
            @endforeach
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Team directory</h2>
                <p class="muted" style="margin: 0;">Users, their assigned roles and authority scopes.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Name</th><th>Email</th><th>Role &amp; scope</th></tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td><strong>{{ $user->name }}</strong></td>
                            <td>{{ $user->email }}</td>
                            <td>
                                <div class="tag-list">
                                    @forelse ($user->roles as $role)
                                        <span class="pill">
                                            {{ $role->name }} · {{ $role->pivot->scope_type }}{{ $role->pivot->scope_value ? ': '.$role->pivot->scope_value : '' }}
                                        </span>
                                    @empty
                                        <span class="muted">No role</span>
                                    @endforelse
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Active delegations</h2>
                <p class="muted" style="margin: 0;">Temporary authority currently granted across the team.</p>
            </div>
            <a href="{{ route('delegations.index') }}" class="btn btn-outline btn-small">Manage delegations</a>
        </div>
        @if ($activeDelegations->isEmpty())
            <div class="empty">No active delegations.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Role</th><th>Scope</th><th>Delegator</th><th>Delegatee</th><th>Ends</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($activeDelegations as $delegation)
                            <tr>
                                <td>{{ $delegation->role->name }}</td>
                                <td>{{ $delegation->scope_type }}{{ $delegation->scope_value ? ': '.$delegation->scope_value : '' }}</td>
                                <td>{{ $delegation->delegator->name }}</td>
                                <td>{{ $delegation->delegatee->name }}</td>
                                <td>{{ $delegation->ends_at?->format('d M Y') ?? 'No end date' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
