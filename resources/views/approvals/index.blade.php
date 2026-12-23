@extends('layouts.app')

@section('title', 'Approvals')

@section('content')
<div class="page-head">
    <div>
        <h1>Content Approval</h1>
        <p class="muted">Multi-level approval: Department Head at level 1, then Dean at level 2.</p>
    </div>
</div>

<section class="card">
    <h2>Waiting on {{ $user->role }}</h2>
    @if ($actionable->isEmpty())
        <p class="empty">No content is waiting for your role.</p>
    @else
        <div class="approval-list">
            @foreach ($actionable as $content)
                <article class="approval-card">
                    <div class="card-head">
                        <div>
                            <h3><a href="{{ route('content.show', $content) }}">{{ $content->title }}</a></h3>
                            <p class="muted small">{{ $content->typeLabel() }} · submitted by {{ $content->creator->name }} · {{ $content->submitted_at?->format('d M Y H:i') }}</p>
                        </div>
                        <span class="badge badge-submitted">{{ $content->currentApprovalStep()?->label }}</span>
                    </div>
                    <div class="approval-actions">
                        <form method="POST" action="{{ route('approvals.approve', $content) }}" class="form-stack">
                            @csrf
                            <label class="field"><span>Comment (optional)</span><textarea name="comments" rows="2"></textarea></label>
                            <button type="submit" class="btn btn-primary">Approve</button>
                        </form>
                        <form method="POST" action="{{ route('approvals.reject', $content) }}" class="form-stack">
                            @csrf
                            <label class="field"><span>Rejection reason (required)</span><textarea name="comments" rows="2" required></textarea></label>
                            <button type="submit" class="btn btn-danger">Reject</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

<section class="card">
    <h2>All content in approval</h2>
    @if ($contents->isEmpty())
        <p class="empty">There is no content in the approval workflow.</p>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Title</th><th>Type</th><th>Author</th><th>Current step</th><th>Submitted</th><th></th></tr></thead>
                <tbody>
                    @foreach ($contents as $content)
                        @php $step = $content->currentApprovalStep(); @endphp
                        <tr>
                            <td><a href="{{ route('content.show', $content) }}"><strong>{{ $content->title }}</strong></a></td>
                            <td>{{ $content->typeLabel() }}</td>
                            <td>{{ $content->creator->name }} <span class="muted small">({{ $content->creator->role }})</span></td>
                            <td>{{ $step?->label }} <span class="muted small">· {{ $step?->role_required }}</span></td>
                            <td>{{ $content->submitted_at?->format('d M Y H:i') }}</td>
                            <td class="text-right"><a href="{{ route('content.show', $content) }}">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
