@extends('layouts.app')

@section('title', 'Create account')

@section('content')
<div class="auth-wrap">
    <div class="auth-card">
        <p class="eyebrow">SEU CMS</p>
        <h1>Create a content team account</h1>
        <p class="muted">New accounts begin with the Lecturer role scoped to the department you enter. A Vice Chancellor can broaden authority or delegate it later.</p>

        <form method="POST" action="{{ route('register.store') }}" class="stack" style="margin-top: 22px;">
            @csrf
            <div class="field">
                <label for="name">Full name</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
            </div>
            <div class="field">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
            </div>
            <div class="field">
                <label for="department">Department</label>
                <input id="department" type="text" name="department" value="{{ old('department') }}" required placeholder="e.g. Computer Science">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required autocomplete="new-password">
                <span class="hint">At least 8 characters.</span>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn btn-primary full-width">Create account</button>
        </form>

        <p class="muted" style="margin: 16px 0 0; font-size: 13px;">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    </div>
</div>
@endsection
