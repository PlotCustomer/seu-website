@extends('layouts.app')

@section('title', 'Create content')

@section('content')
<div class="page-head">
    <div>
        <h1>Content Creation</h1>
        <p class="muted">Run the Manage content process. Content is saved as a draft before approval.</p>
    </div>
</div>

@include('content._form', [
    'action' => route('content.store'),
    'method' => 'POST',
    'content' => $content,
    'types' => $types,
])
@endsection
