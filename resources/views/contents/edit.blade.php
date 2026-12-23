@extends('layouts.app')

@section('title', 'Edit '.$content->title)
@section('heading', 'Edit content')

@section('actions')
    <a href="{{ route('contents.show', $content) }}" class="btn btn-outline">Back to content</a>
@endsection

@section('content')
    @include('contents._form', ['content' => $content, 'types' => $types])
@endsection
