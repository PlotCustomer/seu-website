@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<div class="auth-wrap">
    <div class="auth-card">
        <p class="eyebrow">SEU CMS</p>
        <h1>Sign in to Content Management</h1>
        <p class="muted">Create, manage and approve official SEU content through scoped, auditable multi-level workflows.</p>

        <form method="POST" action="{{ route('login.store') }}" class="stack" style="margin-top: 22px;">
            @csrf
            <div class="field">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
            </div>
            <label class="checkbox-row">
                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                Keep me signed in
            </label>
            <button type="submit" class="btn btn-primary full-width">Sign in</button>
        </form>

        <p class="muted" style="margin: 16px 0 0; font-size: 13px;">New to the team? <a href="{{ route('register') }}">Create an account</a></p>

        <div class="demo-accounts">
            <h3>Preview accounts</h3>
            <p class="muted" style="font-size: 13px;">All demo accounts use the password <code>password</code>.</p>
            <div class="table-wrap">
                <table>
                    <tbody>
                        <tr><td><strong>Vice Chancellor</strong></td><td><code>vc@seu.edu</code></td></tr>
                        <tr><td><strong>Dean</strong></td><td><code>dean@seu.edu</code></td></tr>
                        <tr><td><strong>Head Of Department</strong></td><td><code>hod@seu.edu</code></td></tr>
                        <tr><td><strong>Department Head</strong></td><td><code>depthead@seu.edu</code></td></tr>
                        <tr><td><strong>Examination Registrar</strong></td><td><code>exam@seu.edu</code></td></tr>
                        <tr><td><strong>Faculty Registrar</strong></td><td><code>registrar@seu.edu</code></td></tr>
                        <tr><td><strong>Lecturer In Charge</strong></td><td><code>lic@seu.edu</code></td></tr>
                        <tr><td><strong>Lecturer</strong></td><td><code>lecturer@seu.edu</code></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
