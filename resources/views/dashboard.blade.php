@extends('layouts.app')

@section('title', 'Overview')
@section('heading', 'Overview')

@section('actions')
    <a href="{{ route('contents.create') }}" class="btn btn-primary">New content</a>
    <a href="{{ route('approvals.index') }}" class="btn btn-outline">Approval queue</a>
@endsection

@section('content')
<div class="stack">
    <div class="grid-4">
        <div class="stat-card">
            <div class="stat-value">{{ $totalContents }}</div>
            <div class="stat-label">Content in your scope</div>
        </div>
        <div class="stat-card warning">
            <div class="stat-value">{{ $counts['in_review'] }}</div>
            <div class="stat-label">Awaiting approval</div>
        </div>
        <div class="stat-card success">
            <div class="stat-value">{{ $counts['approved'] }}</div>
            <div class="stat-label">Approved</div>
        </div>
        <div class="stat-card danger">
            <div class="stat-value">{{ $pendingApprovals->count() }}</div>
            <div class="stat-label">Actions waiting for you</div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Your authority</h2>
                <p class="muted" style="margin: 0;">Roles and active delegations applied to your work.</p>
            </div>
            <a href="{{ route('delegations.index') }}" class="btn btn-outline btn-small">Manage delegations</a>
        </div>
        <div class="tag-list">
            @forelse ($authorities as $authority)
                <span class="badge badge-teal">
                    {{ $authority['role'] }} · {{ $authority['scope_type'] }}{{ $authority['scope_value'] ? ': '.$authority['scope_value'] : '' }}
                </span>
            @empty
                <span class="muted">No authority assigned yet.</span>
            @endforelse
        </div>
    </div>

    <div class="grid-2 section-grid">
        <div class="panel" style="margin-top: 0;">
            <div class="panel-head">
                <div>
                    <h2>Waiting for your approval</h2>
                    <p class="muted" style="margin: 0;">Steps where your role or delegation can decide.</p>
                </div>
                <span class="badge badge-warning">{{ $pendingApprovals->count() }} pending</span>
            </div>
            @forelse ($pendingApprovals as $approval)
                <div class="spread" style="padding: 12px 0; border-bottom: 1px solid var(--line);">
                    <div>
                        <a href="{{ route('contents.show', $approval->content) }}" class="cell-title">{{ $approval->content->title }}</a>
                        <span class="cell-sub">{{ $approval->content->typeLabel() }} · Level {{ $approval->level }} · {{ $approval->role->name }}</span>
                    </div>
                    <span class="badge badge-warning">Review</span>
                </div>
            @empty
                <div class="empty">Nothing is waiting for your decision.</div>
            @endforelse
        </div>

        <div class="panel" style="margin-top: 0;">
            <div class="panel-head">
                <div>
                    <h2>Your drafts &amp; returned items</h2>
                    <p class="muted" style="margin: 0;">Continue work before submitting for approval.</p>
                </div>
            </div>
            @forelse ($myDrafts as $content)
                <div class="spread" style="padding: 12px 0; border-bottom: 1px solid var(--line);">
                    <div>
                        <a href="{{ route('contents.show', $content) }}" class="cell-title">{{ $content->title }}</a>
                        <span class="cell-sub">{{ $content->typeLabel() }} · updated {{ $content->updated_at->diffForHumans() }}</span>
                    </div>
                    <span class="badge badge-{{ $content->statusTone() }}">{{ $content->statusLabel() }}</span>
                </div>
            @empty
                <div class="empty">You have no drafts or returned content.</div>
            @endforelse
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Recent audit activity</h2>
                <p class="muted" style="margin: 0;">The latest traceable actions across content management.</p>
            </div>
            <a href="{{ route('audit.index') }}" class="btn btn-outline btn-small">Open audit trail</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Action</th><th>Content</th><th>By</th><th>When</th></tr>
                </thead>
                <tbody>
                    @forelse ($recentActivity as $log)
                        <tr>
                            <td><span class="badge badge-neutral">{{ $log->actionLabel() }}</span></td>
                            <td>
                                @if ($log->content)
                                    <a href="{{ route('contents.show', $log->content) }}">{{ $log->content->title }}</a>
                                @else
                                    {{ $log->metadata['title'] ?? '—' }}
                                @endif
                            </td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td class="nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">No activity recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
