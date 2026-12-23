@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="page-head">
    <div>
        <h1>Content Management dashboard</h1>
        <p class="muted">Signed in as <strong>{{ $user->name }}</strong> · {{ $user->role }}</p>
    </div>
    <a href="{{ route('content.create') }}" class="btn btn-primary">Create content</a>
</div>

<div class="stat-grid">
    <div class="stat-card"><span>Total content</span><strong>{{ $counts['total'] }}</strong></div>
    <div class="stat-card"><span>Drafts</span><strong>{{ $counts['draft'] }}</strong></div>
    <div class="stat-card"><span>In approval</span><strong>{{ $counts['submitted'] }}</strong></div>
    <div class="stat-card"><span>Approved</span><strong>{{ $counts['approved'] }}</strong></div>
    <div class="stat-card"><span>Rejected</span><strong>{{ $counts['rejected'] }}</strong></div>
</div>

<div class="two-col">
    <section class="card">
        <div class="card-head">
            <h2>Approvals waiting on you</h2>
            <a href="{{ route('approvals.index') }}">Open approvals</a>
        </div>
        @if ($actionable->isEmpty())
            <p class="empty">No content is waiting for your role right now.</p>
        @else
            <div class="list-stack">
                @foreach ($actionable as $content)
                    <a class="list-item" href="{{ route('content.show', $content) }}">
                        <div>
                            <strong>{{ $content->title }}</strong>
                            <span class="muted">{{ $content->typeLabel() }} · {{ $content->creator->name }}</span>
                        </div>
                        <span class="badge badge-submitted">Review</span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Your drafts and returned content</h2>
            <a href="{{ route('content.index') }}">All content</a>
        </div>
        @if ($myDrafts->isEmpty())
            <p class="empty">You have no drafts or returned content.</p>
        @else
            <div class="list-stack">
                @foreach ($myDrafts as $content)
                    <a class="list-item" href="{{ route('content.show', $content) }}">
                        <div>
                            <strong>{{ $content->title }}</strong>
                            <span class="muted">{{ $content->typeLabel() }}</span>
                        </div>
                        @include('partials.status-badge', ['status' => $content->status])
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</div>

<section class="card">
    <div class="card-head">
        <h2>Recent audit trail</h2>
        <a href="{{ route('audit.index') }}">Full audit trail</a>
    </div>
    @if ($recentLogs->isEmpty())
        <p class="empty">No activity has been recorded yet.</p>
    @else
        <div class="table-wrap">
            <table class="table table-compact">
                <thead>
                    <tr><th>When</th><th>Actor</th><th>Role</th><th>Action</th><th>Content</th></tr>
                </thead>
                <tbody>
                    @foreach ($recentLogs as $log)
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
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
