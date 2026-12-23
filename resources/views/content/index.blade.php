@extends('layouts.app')

@section('title', 'Content')

@section('content')
<div class="page-head">
    <div>
        <h1>Content Management</h1>
        <p class="muted">Create, review and manage Mark Sheets, Press Releases and Profiles.</p>
    </div>
    <a href="{{ route('content.create') }}" class="btn btn-primary">Create content</a>
</div>

<section class="card">
    <form method="GET" action="{{ route('content.index') }}" class="filters">
        <label class="field">
            <span>Search</span>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Title or summary">
        </label>
        <label class="field">
            <span>Type</span>
            <select name="type">
                <option value="">All types</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="field">
            <span>Status</span>
            <select name="status">
                <option value="">All statuses</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <div class="filter-actions">
            <button type="submit" class="btn btn-secondary">Filter</button>
            <a href="{{ route('content.index') }}" class="btn btn-ghost">Reset</a>
        </div>
    </form>

    @if ($contents->isEmpty())
        <p class="empty">No content matches these filters.</p>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Author</th>
                        <th>Updated</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($contents as $content)
                        <tr>
                            <td>
                                <a href="{{ route('content.show', $content) }}"><strong>{{ $content->title }}</strong></a>
                                @if ($content->summary)
                                    <div class="muted small">{{ \Illuminate\Support\Str::limit($content->summary, 90) }}</div>
                                @endif
                            </td>
                            <td>{{ $content->typeLabel() }}</td>
                            <td>@include('partials.status-badge', ['status' => $content->status])</td>
                            <td>{{ $content->creator->name }}</td>
                            <td>{{ $content->updated_at->format('d M Y H:i') }}</td>
                            <td class="text-right"><a href="{{ route('content.show', $content) }}">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $contents->links() }}</div>
    @endif
</section>
@endsection
