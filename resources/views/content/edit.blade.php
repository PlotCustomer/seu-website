@extends('layouts.app')

@section('title', 'Edit content')

@section('content')
<div class="page-head">
    <div>
        <h1>Edit {{ $content->typeLabel() }}</h1>
        <p class="muted">{{ $content->title }}</p>
    </div>
</div>

@include('content._form', [
    'action' => route('content.update', $content),
    'method' => 'PUT',
    'content' => $content,
    'types' => $types,
])
@endsection
