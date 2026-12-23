<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SEU CMS') · SEU Content Management System</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="{{ route('website.index') }}">
            <span class="brand-mark">SEU</span>
            <span class="brand-text">Content Management System</span>
        </a>
        <nav class="nav">
            <a href="{{ route('website.index') }}">Website</a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('content.index') }}">Content</a>
                <a href="{{ route('content.create') }}">Create content</a>
                <a href="{{ route('approvals.index') }}">Approvals</a>
                <a href="{{ route('audit.index') }}">Audit trail</a>
                <span class="role-pill">{{ auth()->user()->role }}</span>
                <form method="POST" action="{{ route('logout') }}" class="inline-form">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm">Sign out</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Sign in</a>
            @endauth
        </nav>
    </div>
</header>

<main class="container page">
    @include('partials.errors')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @yield('content')
</main>

<footer class="footer">
    <div class="container footer-inner">
        <span>SEU · Website &amp; Content Management</span>
        <span>Roles · Content creation · Multi-level approval · Audit trail</span>
    </div>
</footer>
<script src="{{ asset('js/app.js') }}" defer></script>
@stack('scripts')
</body>
</html>
