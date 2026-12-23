@extends('layouts.app')

@section('title', 'Audit trail')

@section('content')
<div class="page-head">
    <div>
        <h1>Audit trail</h1>
        <p class="muted">Every content action is recorded with actor, role, time and details.</p>
    </div>
</div>

<section class="card">
    <form method="GET" action="{{ route('audit.index') }}" class="filters">
        <label class="field">
            <span>Action</span>
            <select name="action">
                <option value="">All actions</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </label>
        <div class="filter-actions">
            <button type="submit" class="btn btn-secondary">Filter</button>
            <a href="{{ route('audit.index') }}" class="btn btn-ghost">Reset</a>
        </div>
    </form>

    @if ($logs->isEmpty())
        <p class="empty">No audit entries found.</p>
    @else
        <div class="table-wrap">
            <table class="table table-compact">
                <thead><tr><th>When</th><th>Actor</th><th>Role</th><th>Action</th><th>Content</th><th>Details</th><th>IP</th></tr></thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d M Y H:i') }}</td>
                            <td>{{ $log->actor?->name ?? 'System' }}</td>
                            <td>{{ $log->actor_role ?? '—' }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td>
                                @if ($log->content)
                                    <a href="{{ route('content.show', $log->content) }}">{{ $log->content->title }}</a>
                                @else
                                    {{ $log->details['title'] ?? '—' }}
                                @endif
                            </td>
                            <td class="small muted">{{ json_encode($log->details) }}</td>
                            <td class="small muted">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $logs->links() }}</div>
    @endif
</section>
@endsection
