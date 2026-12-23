@extends('layouts.app')

@section('title', $content->title)
@section('heading', $content->title)

@section('actions')
    @if ($canEdit)
        <a href="{{ route('contents.edit', $content) }}" class="btn btn-outline">Edit</a>
    @endif
    @if ($canSubmit)
        <form method="POST" action="{{ route('contents.submit', $content) }}" style="display:inline;">
            @csrf
            <button type="submit" class="btn btn-primary">Submit for approval</button>
        </form>
    @endif
    @if ($content->status === 'approved' && $content->published_at)
        <a href="{{ route('public.show', $content) }}" class="btn btn-outline">View published</a>
    @endif
@endsection

@section('content')
<div class="detail-grid">
    <div class="stack">
        <div class="panel">
            <div class="panel-head">
                <div class="meta-row">
                    <span class="pill">{{ $content->typeLabel() }}</span>
                    <span class="badge badge-{{ $content->statusTone() }}">{{ $content->statusLabel() }}</span>
                    @if ($content->published_at)
                        <span class="badge badge-success">Published {{ $content->published_at->format('d M Y') }}</span>
                    @endif
                </div>
            </div>

            @if ($content->summary)
                <p class="muted" style="font-size: 16px;">{{ $content->summary }}</p>
            @endif

            <dl class="kv" style="margin-top: 18px;">
                <dt>Author</dt>
                <dd>{{ $content->author->name }}</dd>
                <dt>Faculty</dt>
                <dd>{{ $content->faculty ?: '—' }}</dd>
                <dt>Department</dt>
                <dd>{{ $content->department ?: '—' }}</dd>
                <dt>Created</dt>
                <dd>{{ $content->created_at->format('d M Y H:i') }}</dd>
                <dt>Last updated</dt>
                <dd>{{ $content->updated_at->format('d M Y H:i') }}</dd>
                @if ($content->submitted_at)
                    <dt>Submitted</dt>
                    <dd>{{ $content->submitted_at->format('d M Y H:i') }}</dd>
                @endif
                @if ($content->approved_at)
                    <dt>Approved</dt>
                    <dd>{{ $content->approved_at->format('d M Y H:i') }}</dd>
                @endif
                @if ($content->rejected_at)
                    <dt>Returned</dt>
                    <dd>{{ $content->rejected_at->format('d M Y H:i') }}</dd>
                @endif
            </dl>

            @if (filled($content->fields))
                <div class="divider"></div>
                <h3>Structured fields</h3>
                <dl class="kv">
                    @foreach (config('cms.content_types.'.$content->type.'.fields', []) as $key => $definition)
                        @if (filled($content->field($key)))
                            <dt>{{ $definition['label'] }}</dt>
                            <dd>{{ $content->field($key) }}</dd>
                        @endif
                    @endforeach
                </dl>
            @endif

            @if ($content->body)
                <div class="divider"></div>
                <h3>Body</h3>
                <div class="prose">{{ $content->body }}</div>
            @endif
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Approval workflow</h2>
                    <p class="muted" style="margin: 0;">Multi-level approval chain for this {{ strtolower($content->typeLabel()) }}.</p>
                </div>
            </div>

            @if ($content->approvals->isEmpty())
                <div class="empty">This content has not been submitted for approval yet.</div>
            @else
                @foreach ($content->approvals->groupBy('round') as $round => $steps)
                    <div style="margin-bottom: 18px;">
                        <p class="eyebrow">Round {{ $round }}</p>
                        <ul class="timeline">
                            @foreach ($steps as $step)
                                @php
                                    $stateClass = match ($step->status) {
                                        'approved' => 'done',
                                        'pending' => 'current',
                                        'rejected' => 'rejected',
                                        default => '',
                                    };
                                    $statusTone = match ($step->status) {
                                        'approved' => 'success',
                                        'pending' => 'warning',
                                        'rejected' => 'danger',
                                        default => 'neutral',
                                    };
                                @endphp
                                <li class="{{ $stateClass }}">
                                    <strong>Level {{ $step->level }} · {{ $step->role->name }}</strong>
                                    <small>
                                        <span class="badge badge-{{ $statusTone }}">{{ ucfirst($step->status) }}</span>
                                        @if ($step->approver)
                                            by {{ $step->approver->name }}
                                        @endif
                                        @if ($step->decided_at)
                                            · {{ $step->decided_at->format('d M Y H:i') }}
                                        @endif
                                    </small>
                                    @if ($step->comment)
                                        <div class="comment-box">{{ $step->comment }}</div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            @endif
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Audit trail</h2>
                    <p class="muted" style="margin: 0;">Every action on this content is recorded immutably.</p>
                </div>
            </div>
            @forelse ($content->auditLogs as $log)
                <div class="spread" style="padding: 11px 0; border-bottom: 1px solid var(--line);">
                    <div>
                        <strong>{{ $log->actionLabel() }}</strong>
                        <span class="cell-sub">
                            {{ $log->user?->name ?? 'System' }}
                            · {{ $log->created_at?->format('d M Y H:i:s') }}
                            @if ($log->ip_address) · {{ $log->ip_address }} @endif
                        </span>
                        @if ($log->metadata)
                            <div class="cell-sub mono">{{ json_encode($log->metadata, JSON_UNESCAPED_SLASHES) }}</div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="empty">No audit entries yet.</div>
            @endforelse
        </div>
    </div>

    <div class="stack">
        @if ($canApprove && $currentApproval)
            <div class="panel" style="margin-top: 0; border-color: #ecd18a; background: #fffdf7;">
                <p class="eyebrow">Your decision</p>
                <h2>Level {{ $currentApproval->level }} approval</h2>
                <p class="muted">You are acting as <strong>{{ $currentApproval->role->name }}</strong>. Your decision is recorded in the audit trail.</p>

                <form method="POST" action="{{ route('approvals.approve', [$content, $currentApproval]) }}" class="stack" style="margin-top: 14px;">
                    @csrf
                    <div class="field">
                        <label for="approve_comment">Comment (optional)</label>
                        <textarea id="approve_comment" name="comment" rows="3" placeholder="Add a note for the record."></textarea>
                    </div>
                    <button type="submit" class="btn btn-success">Approve this level</button>
                </form>

                <div class="divider"></div>

                <form method="POST" action="{{ route('approvals.reject', [$content, $currentApproval]) }}" class="stack">
                    @csrf
                    <div class="field">
                        <label for="reject_comment">Reason for returning</label>
                        <textarea id="reject_comment" name="comment" rows="3" required placeholder="Explain what the author needs to change."></textarea>
                    </div>
                    <button type="submit" class="btn btn-danger-outline">Return to author</button>
                </form>
            </div>
        @elseif ($currentApproval && in_array($content->status, ['submitted', 'in_review']))
            <div class="panel" style="margin-top: 0;">
                <p class="eyebrow">Current stage</p>
                <h2>Level {{ $currentApproval->level }} · {{ $currentApproval->role->name }}</h2>
                <p class="muted" style="margin-bottom: 0;">Waiting for an authorised {{ $currentApproval->role->name }} to decide.</p>
            </div>
        @endif

        <div class="panel" style="margin-top: 0;">
            <h2>Governance</h2>
            <dl class="kv" style="grid-template-columns: 1fr; gap: 3px;">
                <dt>Content ID</dt>
                <dd>#{{ $content->id }}</dd>
                <dt>Current round</dt>
                <dd>{{ $content->current_round }}</dd>
                <dt>Authority scope</dt>
                <dd>{{ $content->department ?: $content->faculty ?: 'Institution' }}</dd>
            </dl>

            @if ($canSubmit)
                <div class="divider"></div>
                <p class="muted" style="font-size: 13px;">Submitting locks this draft into the configured approval chain: {{ implode(' → ', config('cms.content_types.'.$content->type.'.approval_chain', [])) }}.</p>
                <form method="POST" action="{{ route('contents.submit', $content) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary full-width">Submit for approval</button>
                </form>
            @endif

            @if ($canEdit && in_array($content->status, ['draft', 'rejected']))
                <div class="divider"></div>
                <form method="POST" action="{{ route('contents.destroy', $content) }}" onsubmit="return confirm('Delete this content permanently?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger-outline full-width">Delete content</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
