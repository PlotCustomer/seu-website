@extends('layouts.app')

@section('title', $content->title)

@section('content')
<p><a href="{{ route('website.index') }}">← Back to website</a></p>

<article class="card article-page">
    <span class="eyebrow">{{ $content->typeLabel() }}</span>
    @if ($content->type === 'press_release' && $content->pressRelease)
        <h1>{{ $content->pressRelease->headline }}</h1>
        <p class="muted">{{ $content->pressRelease->release_date?->format('d M Y') }}@if ($content->pressRelease->location) · {{ $content->pressRelease->location }}@endif</p>
        <div class="prose">{!! nl2br(e($content->pressRelease->body)) !!}</div>
        @if ($content->pressRelease->contact_name || $content->pressRelease->contact_email)
            <hr>
            <p class="muted">Media contact: {{ $content->pressRelease->contact_name }} · {{ $content->pressRelease->contact_email }}</p>
        @endif
    @elseif ($content->type === 'profile' && $content->profile)
        <h1>{{ $content->profile->full_name }}</h1>
        <p class="muted">{{ $content->profile->position }}@if ($content->profile->department) · {{ $content->profile->department }}@endif</p>
        <div class="prose">{!! nl2br(e($content->profile->biography)) !!}</div>
        <hr>
        <p class="muted">Email: {{ $content->profile->email ?? '—' }} · Phone: {{ $content->profile->phone ?? '—' }}</p>
    @endif
</article>
@endsection
