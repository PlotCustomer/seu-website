@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<div class="auth-grid">
    <section class="card auth-card">
        <h1>Sign in to SEU CMS</h1>
        <p class="muted">Use your SEU staff account to create and approve content.</p>
        <form method="POST" action="{{ route('login.store') }}" class="form-stack">
            @csrf
            <label class="field">
                <span>Email address</span>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </label>
            <label class="field">
                <span>Password</span>
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <label class="checkbox">
                <input type="checkbox" name="remember" value="1"> Remember me
            </label>
            <button type="submit" class="btn btn-primary">Sign in</button>
        </form>
    </section>

    <section class="card">
        <h2>Demo accounts</h2>
        <p class="muted">Every account below uses the password <code>password</code>.</p>
        <div class="table-wrap">
            <table class="table table-compact">
                <thead>
                    <tr><th>Role</th><th>Email</th></tr>
                </thead>
                <tbody>
                    @foreach (\App\Support\Roles::demoEmails() as $role => $email)
                        <tr>
                            <td>{{ $role }}</td>
                            <td><code>{{ $email }}</code></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="hint">Multi-level approval: <strong>Department Head</strong> reviews at level 1, then <strong>Dean</strong> gives final approval at level 2.</p>
    </section>
</div>
@endsection
