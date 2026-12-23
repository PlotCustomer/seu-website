@extends('layouts.app')

@section('title', 'Audit trail')
@section('heading', 'Audit trail')

@section('content')
<div class="panel">
    <div class="panel-head">
        <div>
            <h2>Immutable activity record</h2>
            <p class="muted" style="margin: 0;">Every creation, update, submission, approval, return and delegation is captured with actor, time and network origin.</p>
        </div>
        <span class="badge badge-success">Audit trail compliance</span>
    </div>

    <form method="GET" action="{{ route('audit.index') }}" class="filter-bar">
        <div class="field">
            <label for="q">Search</label>
            <input id="q" type="text" name="q" value="{{ request('q') }}" placeholder="Action, user or content title">
        </div>
        <div class="field narrow">
            <label for="action">Action</label>
            <select id="action" name="action">
                <option value="">All actions</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
        @if (request()->hasAny(['q', 'action']))
            <a href="{{ route('audit.index') }}" class="btn btn-outline">Clear</a>
        @endif
    </form>

    @if ($logs->isEmpty())
        <div class="empty">No audit entries match these filters.</div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>When</th><th>Action</th><th>Content</th><th>Actor</th><th>Details</th><th>Origin</th></tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        <tr>
                            <td class="nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                            <td><span class="badge badge-neutral">{{ $log->actionLabel() }}</span></td>
                            <td>
                                @if ($log->content)
                                    <a href="{{ route('contents.show', $log->content) }}">{{ $log->content->title }}</a>
                                @else
                                    {{ $log->metadata['title'] ?? '—' }}
                                @endif
                            </td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td>
                                @if ($log->metadata)
                                    <details>
                                        <summary class="muted" style="cursor:pointer; font-size: 12px;">View metadata</summary>
                                        <div class="mono" style="margin-top: 6px; max-width: 340px; word-break: break-word;">{{ json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</div>
                                    </details>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td class="mono">{{ $log->ip_address ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top: 16px;">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
