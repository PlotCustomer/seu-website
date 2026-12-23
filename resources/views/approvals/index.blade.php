@extends('layouts.app')

@section('title', 'Approvals')
@section('heading', 'Approval queue')

@section('content')
<div class="stack">
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Waiting for your decision</h2>
                <p class="muted" style="margin: 0;">Each request is matched to your assigned or delegated role within the content's faculty or department scope.</p>
            </div>
            <span class="badge badge-warning">{{ $pending->count() }} pending</span>
        </div>

        @forelse ($pending as $approval)
            <div style="padding: 18px 0; border-bottom: 1px solid var(--line);">
                <div class="spread" style="margin-bottom: 12px;">
                    <div>
                        <a href="{{ route('contents.show', $approval->content) }}" class="cell-title" style="font-size: 17px;">{{ $approval->content->title }}</a>
                        <span class="cell-sub">
                            {{ $approval->content->typeLabel() }} · Level {{ $approval->level }} as {{ $approval->role->name }}
                            · submitted by {{ $approval->content->author->name }}
                            · {{ $approval->content->submitted_at?->diffForHumans() }}
                        </span>
                    </div>
                    <div class="meta-row">
                        <span class="pill">{{ $approval->content->department ?: $approval->content->faculty ?: 'Institution' }}</span>
                        <span class="badge badge-warning">Awaiting approval</span>
                    </div>
                </div>

                <div class="grid-2">
                    <form method="POST" action="{{ route('approvals.approve', [$approval->content, $approval]) }}" class="stack">
                        @csrf
                        <div class="field">
                            <label for="approve_comment_{{ $approval->id }}">Approve with comment (optional)</label>
                            <textarea id="approve_comment_{{ $approval->id }}" name="comment" rows="2" placeholder="Optional note for the audit trail."></textarea>
                        </div>
                        <button type="submit" class="btn btn-success">Approve</button>
                    </form>

                    <form method="POST" action="{{ route('approvals.reject', [$approval->content, $approval]) }}" class="stack">
                        @csrf
                        <div class="field">
                            <label for="reject_comment_{{ $approval->id }}">Return to author</label>
                            <textarea id="reject_comment_{{ $approval->id }}" name="comment" rows="2" required placeholder="Explain the required changes."></textarea>
                        </div>
                        <button type="submit" class="btn btn-danger-outline">Return for changes</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="empty">You have no approvals waiting. When content reaches a stage matching your authority, it will appear here.</div>
        @endforelse
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Your recent decisions</h2>
                <p class="muted" style="margin: 0;">Approval and return actions you have recorded.</p>
            </div>
        </div>
        @if ($history->isEmpty())
            <div class="empty">No decisions recorded yet.</div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Content</th><th>Level</th><th>Decision</th><th>Comment</th><th>When</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($history as $step)
                            <tr>
                                <td><a href="{{ route('contents.show', $step->content) }}">{{ $step->content->title }}</a></td>
                                <td>Level {{ $step->level }} · {{ $step->role->name }}</td>
                                <td>
                                    <span class="badge badge-{{ $step->status === 'approved' ? 'success' : 'danger' }}">{{ ucfirst($step->status) }}</span>
                                </td>
                                <td>{{ $step->comment ?: '—' }}</td>
                                <td class="nowrap">{{ $step->decided_at?->format('d M Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
