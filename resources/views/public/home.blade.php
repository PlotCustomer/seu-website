@extends('layouts.app')

@section('title', 'SEU Website')

@section('content')
<section class="hero">
    <p class="eyebrow">Stellenbosch Education University · Official communications</p>
    <h1>One trusted place for SEU content, from creation to multi-level approval.</h1>
    <p>The SEU Content Management System brings press releases, profiles and mark sheets through clearly scoped review, delegated authority and a complete audit trail.</p>
    <div class="btn-row">
        @auth
            <a href="{{ route('dashboard') }}" class="btn">Open CMS dashboard</a>
        @else
            <a href="{{ route('login') }}" class="btn">Sign in to manage content</a>
        @endauth
    </div>
</section>

<div class="grid-3" style="margin-bottom: 34px;">
    <div class="panel">
        <span class="badge badge-teal">Content Creation</span>
        <h3 style="margin-top: 12px;">Manage Content</h3>
        <p class="muted" style="margin-bottom: 0;">Draft press releases, profiles and mark sheets with structured fields tailored to each content type.</p>
    </div>
    <div class="panel">
        <span class="badge badge-gold">Content Approval</span>
        <h3 style="margin-top: 12px;">Multi-level Approval</h3>
        <p class="muted" style="margin-bottom: 0;">Every submission follows a defined chain of authority, from department to faculty and institution.</p>
    </div>
    <div class="panel">
        <span class="badge badge-success">Governance</span>
        <h3 style="margin-top: 12px;">Audit Trail Compliance</h3>
        <p class="muted" style="margin-bottom: 0;">Scoped authority, delegated administration and an immutable record of every content decision.</p>
    </div>
</div>

<section class="public-section">
    <div class="panel-head">
        <div>
            <p class="eyebrow">Approved &amp; published</p>
            <h2>Latest press releases</h2>
        </div>
        @auth<a href="{{ route('contents.index', ['type' => 'press_release']) }}" class="btn btn-outline btn-small">Manage press releases</a>@endauth
    </div>
    @if ($releases->isEmpty())
        <div class="empty">No press releases have been published yet.</div>
    @else
        <div class="grid-3">
            @foreach ($releases as $release)
                <a href="{{ route('public.show', $release) }}" class="content-card">
                    <div class="meta-row">
                        <span class="badge badge-teal">Press Release</span>
                        <span>{{ $release->published_at?->format('d M Y') }}</span>
                    </div>
                    <h3>{{ $release->title }}</h3>
                    <p>{{ \Illuminate\Support\Str::limit($release->summary ?: $release->body, 150) }}</p>
                    <div class="meta-row">
                        <span>{{ $release->field('department') ?: $release->department ?: 'SEU' }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</section>

<section class="public-section">
    <div class="panel-head">
        <div>
            <p class="eyebrow">Approved &amp; published</p>
            <h2>Profiles</h2>
        </div>
        @auth<a href="{{ route('contents.index', ['type' => 'profile']) }}" class="btn btn-outline btn-small">Manage profiles</a>@endauth
    </div>
    @if ($profiles->isEmpty())
        <div class="empty">No profiles have been published yet.</div>
    @else
        <div class="grid-3">
            @foreach ($profiles as $profile)
                <a href="{{ route('public.show', $profile) }}" class="content-card">
                    <div class="meta-row">
                        <span class="badge badge-gold">Profile</span>
                        <span>{{ $profile->published_at?->format('d M Y') }}</span>
                    </div>
                    <h3>{{ $profile->title }}</h3>
                    <p>{{ \Illuminate\Support\Str::limit($profile->summary ?: $profile->body, 150) }}</p>
                    <div class="meta-row">
                        <span>{{ $profile->field('position') ?: 'SEU community' }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</section>
@endsection
