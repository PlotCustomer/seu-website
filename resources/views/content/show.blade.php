@extends('layouts.app')

@section('title', $content->title)

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">{{ $content->typeLabel() }}</div>
        <h1>{{ $content->title }}</h1>
        <p class="muted">
            Created by {{ $content->creator->name }} ({{ $content->creator->role }})
            · Updated {{ $content->updated_at->format('d M Y H:i') }}
        </p>
    </div>
    <div class="head-actions">
        @include('partials.status-badge', ['status' => $content->status])
        @can('update', $content)
            <a href="{{ route('content.edit', $content) }}" class="btn btn-secondary">Edit</a>
            <form method="POST" action="{{ route('content.submit', $content) }}" class="inline-form">
                @csrf
                <button type="submit" class="btn btn-primary">Submit for approval</button>
            </form>
            <form method="POST" action="{{ route('content.destroy', $content) }}" class="inline-form" onsubmit="return confirm('Delete this draft?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Delete</button>
            </form>
        @endcan
    </div>
</div>

@if ($content->status === 'rejected' && $content->rejection_reason)
    <div class="alert alert-danger">
        <strong>Returned by approver:</strong> {{ $content->rejection_reason }}
    </div>
@endif

<div class="two-col">
    <section class="card">
        <h2>Content details</h2>
        @if ($content->summary)
            <p>{{ $content->summary }}</p>
        @endif

        @if ($content->type === 'mark_sheet' && $content->markSheet)
            <dl class="details-grid">
                <div><dt>Student name</dt><dd>{{ $content->markSheet->student_name }}</dd></div>
                <div><dt>Student number</dt><dd>{{ $content->markSheet->student_number }}</dd></div>
                <div><dt>Programme</dt><dd>{{ $content->markSheet->programme }}</dd></div>
                <div><dt>Course</dt><dd>{{ $content->markSheet->course }}</dd></div>
                <div><dt>Unit</dt><dd>{{ $content->markSheet->unit_code }} {{ $content->markSheet->unit_title }}</dd></div>
                <div><dt>Marks</dt><dd>{{ rtrim(rtrim(number_format($content->markSheet->marks, 2), '0'), '.') }} ({{ $content->markSheet->grade }})</dd></div>
                <div><dt>Semester</dt><dd>{{ $content->markSheet->semester }}</dd></div>
                <div><dt>Academic year</dt><dd>{{ $content->markSheet->academic_year }}</dd></div>
                @if ($content->markSheet->remarks)
                    <div class="full"><dt>Remarks</dt><dd>{{ $content->markSheet->remarks }}</dd></div>
                @endif
            </dl>
        @elseif ($content->type === 'press_release' && $content->pressRelease)
            <div class="article">
                <h3>{{ $content->pressRelease->headline }}</h3>
                <p class="muted">
                    {{ $content->pressRelease->release_date?->format('d M Y') }}
                    @if ($content->pressRelease->location) · {{ $content->pressRelease->location }} @endif
                </p>
                <div class="prose">{!! nl2br(e($content->pressRelease->body)) !!}</div>
                @if ($content->pressRelease->contact_name || $content->pressRelease->contact_email)
                    <p class="muted small">Media contact: {{ $content->pressRelease->contact_name }} {{ $content->pressRelease->contact_email }}</p>
                @endif
            </div>
        @elseif ($content->type === 'profile' && $content->profile)
            <dl class="details-grid">
                <div><dt>Full name</dt><dd>{{ $content->profile->full_name }}</dd></div>
                <div><dt>Position</dt><dd>{{ $content->profile->position }}</dd></div>
                <div><dt>Department</dt><dd>{{ $content->profile->department ?? '—' }}</dd></div>
                <div><dt>Email</dt><dd>{{ $content->profile->email ?? '—' }}</dd></div>
                <div><dt>Phone</dt><dd>{{ $content->profile->phone ?? '—' }}</dd></div>
                <div class="full"><dt>Biography</dt><dd>{!! nl2br(e($content->profile->biography)) !!}</dd></div>
            </dl>
        @endif
    </section>

    <section class="card">
        <h2>Approval workflow</h2>
        @if ($content->isSubmitted() && $currentStep)
            <div class="current-step">
                <span class="eyebrow">Current step</span>
                <strong>{{ $currentStep->label }}</strong>
                <span class="muted">Waiting for {{ $currentStep->role_required }}</span>
            </div>
            @if ($canApprove)
                <div class="approval-actions">
                    <form method="POST" action="{{ route('approvals.approve', $content) }}" class="form-stack">
                        @csrf
                        <label class="field">
                            <span>Comment (optional)</span>
                            <textarea name="comments" rows="2"></textarea>
                        </label>
                        <button type="submit" class="btn btn-primary">Approve at this level</button>
                    </form>
                    <form method="POST" action="{{ route('approvals.reject', $content) }}" class="form-stack">
                        @csrf
                        <label class="field">
                            <span>Rejection reason (required)</span>
                            <textarea name="comments" rows="2" required></textarea>
                        </label>
                        <button type="submit" class="btn btn-danger">Reject</button>
                    </form>
                </div>
            @endif
        @elseif ($content->isApproved())
            <p class="empty">Approved {{ $content->approved_at?->format('d M Y H:i') }}.</p>
        @else
            <p class="empty">Not currently in the approval workflow.</p>
        @endif

        @php
            $cycles = $content->approvalSteps->groupBy('cycle');
        @endphp
        @forelse ($cycles as $cycle => $steps)
            <div class="timeline-group">
                <h3>Submission cycle {{ $cycle }}</h3>
                <ol class="timeline">
                    @foreach ($steps as $step)
                        <li class="timeline-item timeline-{{ $step->status }}">
                            <div class="timeline-head">
                                <strong>{{ $step->label }}</strong>
                                <span class="badge badge-{{ $step->status }}">{{ ucfirst($step->status) }}</span>
                            </div>
                            <div class="muted small">Required role: {{ $step->role_required }}</div>
                            @if ($step->actor)
                                <div class="small">{{ $step->actor->name }} · {{ $step->acted_at?->format('d M Y H:i') }}</div>
                            @endif
                            @if ($step->comments)
                                <div class="timeline-comment">{{ $step->comments }}</div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        @empty
            <p class="empty">No approval steps yet.</p>
        @endforelse
    </section>
</div>

<section class="card">
    <div class="card-head">
        <h2>Audit trail</h2>
        <a href="{{ route('audit.index') }}">All audit entries</a>
    </div>
    @if ($content->auditLogs->isEmpty())
        <p class="empty">No audit entries yet.</p>
    @else
        <div class="table-wrap">
            <table class="table table-compact">
                <thead><tr><th>When</th><th>Actor</th><th>Role</th><th>Action</th><th>Details</th></tr></thead>
                <tbody>
                    @foreach ($content->auditLogs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d M Y H:i') }}</td>
                            <td>{{ $log->actor?->name ?? 'System' }}</td>
                            <td>{{ $log->actor_role ?? '—' }}</td>
                            <td><code>{{ $log->action }}</code></td>
                            <td class="small muted">{{ json_encode($log->details) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
