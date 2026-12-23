@extends('layouts.app')

@section('title', 'SEU Website')

@section('content')
<section class="hero">
    <div>
        <span class="eyebrow">SEU Website</span>
        <h1>News, people and content from SEU</h1>
        <p>Approved Press Releases and Profiles are published to the website from the SEU Content Management System.</p>
    </div>
    @auth
        <a href="{{ route('dashboard') }}" class="btn btn-primary">Open Content Management</a>
    @else
        <a href="{{ route('login') }}" class="btn btn-primary">Staff sign in</a>
    @endauth
</section>

<section class="card">
    <h2>Press Releases</h2>
    @if ($pressReleases->isEmpty())
        <p class="empty">No approved press releases have been published yet.</p>
    @else
        <div class="website-grid">
            @foreach ($pressReleases as $content)
                <article class="website-card">
                    <span class="badge badge-approved">{{ $content->typeLabel() }}</span>
                    <h3><a href="{{ route('website.show', $content) }}">{{ $content->pressRelease->headline }}</a></h3>
                    <p class="muted small">{{ $content->pressRelease->release_date?->format('d M Y') ?? $content->approved_at?->format('d M Y') }} @if ($content->pressRelease->location) · {{ $content->pressRelease->location }} @endif</p>
                    <p>{{ \Illuminate\Support\Str::limit($content->pressRelease->body, 180) }}</p>
                    <a href="{{ route('website.show', $content) }}">Read release →</a>
                </article>
            @endforeach
        </div>
    @endif
</section>

<section class="card">
    <h2>Profiles</h2>
    @if ($profiles->isEmpty())
        <p class="empty">No approved profiles have been published yet.</p>
    @else
        <div class="website-grid">
            @foreach ($profiles as $content)
                <article class="website-card profile-card">
                    <span class="badge badge-approved">{{ $content->typeLabel() }}</span>
                    <h3><a href="{{ route('website.show', $content) }}">{{ $content->profile->full_name }}</a></h3>
                    <p class="muted">{{ $content->profile->position }}@if ($content->profile->department) · {{ $content->profile->department }}@endif</p>
                    <p>{{ \Illuminate\Support\Str::limit($content->profile->biography, 180) }}</p>
                    <a href="{{ route('website.show', $content) }}">View profile →</a>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection
