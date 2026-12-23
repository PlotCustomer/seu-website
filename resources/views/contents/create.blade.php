@extends('layouts.app')

@section('title', 'New content')
@section('heading', 'New content')

@section('actions')
    <a href="{{ route('contents.index') }}" class="btn btn-outline">Back to content</a>
@endsection

@section('content')
    <p class="muted" style="margin-bottom: 18px;">Start a draft. You can save changes at any time and submit it to the multi-level approval workflow when ready.</p>
    @include('contents._form', ['content' => $content, 'types' => $types])
@endsection
