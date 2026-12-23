<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SEU CMS') · SEU Content Management</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="@auth app-shell @else public-shell @endauth">
@auth
    @php
        $user = auth()->user();
        $primaryRole = $user->roles->sortBy('id')->first();
    @endphp
    <aside class="sidebar">
        <a href="{{ route('dashboard') }}" class="brand">
            <span class="brand-mark">SEU</span>
            <span>
                <strong>SEU CMS</strong>
                <small>Content Management</small>
            </span>
        </a>

        <nav class="side-nav" aria-label="Main navigation">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Overview</a>
            <a href="{{ route('contents.index') }}" class="{{ request()->routeIs('contents.*') ? 'active' : '' }}">Content</a>
            <a href="{{ route('approvals.index') }}" class="{{ request()->routeIs('approvals.*') ? 'active' : '' }}">Approvals</a>
            <a href="{{ route('delegations.index') }}" class="{{ request()->routeIs('delegations.*') ? 'active' : '' }}">Delegations</a>
            <a href="{{ route('audit.index') }}" class="{{ request()->routeIs('audit.*') ? 'active' : '' }}">Audit trail</a>
            <a href="{{ route('team.index') }}" class="{{ request()->routeIs('team.*') ? 'active' : '' }}">Team &amp; roles</a>
        </nav>

        <div class="sidebar-footer">
            <div class="user-chip">
                <span class="avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                <span class="user-meta">
                    <strong>{{ $user->name }}</strong>
                    <small>{{ $primaryRole?->name ?? 'Member' }}</small>
                </span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost btn-small full-width">Sign out</button>
            </form>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div>
                <p class="eyebrow">SEU Content Management System</p>
                <h1>@yield('heading', 'Overview')</h1>
            </div>
            @hasSection('actions')
                <div class="topbar-actions">@yield('actions')</div>
            @endif
        </header>

        <div class="content-wrap">
            @include('partials.flash')
            @yield('content')
        </div>
    </main>
@else
    <header class="public-nav">
        <a href="{{ route('home') }}" class="brand">
            <span class="brand-mark">SEU</span>
            <span>
                <strong>SEU CMS</strong>
                <small>Content Management</small>
            </span>
        </a>
        <nav>
            <a href="{{ route('home') }}">Public website</a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
            @else
                <a href="{{ route('login') }}">Sign in</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-small">Create account</a>
            @endauth
        </nav>
    </header>

    <main class="public-main">
        @include('partials.flash')
        @yield('content')
    </main>
@endauth
</body>
</html>
