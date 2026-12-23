@extends('layouts.app')

@section('title', 'Content')
@section('heading', 'Content')

@section('actions')
    <a href="{{ route('contents.create') }}" class="btn btn-primary">New content</a>
@endsection

@section('content')
<div class="panel">
    <form method="GET" action="{{ route('contents.index') }}" class="filter-bar">
        <div class="field">
            <label for="q">Search</label>
            <input id="q" type="text" name="q" value="{{ request('q') }}" placeholder="Title, summary or author">
        </div>
        <div class="field narrow">
            <label for="type">Type</label>
            <select id="type" name="type">
                <option value="">All types</option>
                @foreach ($types as $key => $type)
                    <option value="{{ $key }}" @selected(request('type') === $key)>{{ $type['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="field narrow">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All statuses</option>
                @foreach (['draft' => 'Draft', 'submitted' => 'Submitted', 'in_review' => 'In review', 'approved' => 'Approved', 'rejected' => 'Returned'] as $key => $label)
                    <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Filter</button>
        @if (request()->hasAny(['q', 'type', 'status']))
            <a href="{{ route('contents.index') }}" class="btn btn-outline">Clear</a>
        @endif
    </form>

    @if ($contents->isEmpty())
        <div class="empty">
            <strong>No content found.</strong>
            <p style="margin: 6px 0 14px;">Create a mark sheet, press release or profile to begin the content management process.</p>
            <a href="{{ route('contents.create') }}" class="btn btn-primary">New content</a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Content</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Stage</th>
                        <th>Author</th>
                        <th>Updated</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($contents as $content)
                        @php $current = $content->currentApproval(); @endphp
                        <tr>
                            <td>
                                <a href="{{ route('contents.show', $content) }}" class="cell-title">{{ $content->title }}</a>
                                <span class="cell-sub">{{ $content->faculty ?: 'No faculty' }}{{ $content->department ? ' · '.$content->department : '' }}</span>
                            </td>
                            <td><span class="pill">{{ $content->typeLabel() }}</span></td>
                            <td><span class="badge badge-{{ $content->statusTone() }}">{{ $content->statusLabel() }}</span></td>
                            <td>
                                @if ($current && in_array($content->status, ['submitted', 'in_review']))
                                    Level {{ $current->level }} · {{ $current->role->name }}
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>{{ $content->author->name }}</td>
                            <td class="nowrap">{{ $content->updated_at->format('d M Y H:i') }}</td>
                            <td class="text-right"><a href="{{ route('contents.show', $content) }}" class="btn btn-outline btn-small">Open</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
