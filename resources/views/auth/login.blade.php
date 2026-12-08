@extends('layouts.auth-modal')

@section('title', 'Login')

@section('modal-content')
<div class="form-head">
    <span class="eyebrow">Welcome back</span>
    <h2 class="form-title">Continue your <span class="grad">recitation.</span></h2>
    <p class="form-sub">Sign in to pick up right where your last verse left off.</p>
</div>

<form method="POST" action="{{ route('login') }}">
    @csrf

    <div class="form-group">
        <label for="email">Email address</label>
        <div class="input-wrap">
            <i class="fas fa-envelope input-icon"></i>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus placeholder="you@example.com">
        </div>
        @error('email')
            <div class="error-message">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="password">Password</label>
        <div class="input-wrap">
            <i class="fas fa-lock input-icon"></i>
            <input id="password" type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
        </div>
        @error('password')
            <div class="error-message">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-row">
        <label class="check" for="remember">
            <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            Remember me
        </label>
        @if (Route::has('password.request'))
            <a href="{{ route('password.request') }}">Forgot password?</a>
        @endif
    </div>

    <button type="submit" class="submit-btn">Sign in <i class="fas fa-arrow-right"></i></button>
</form>

<div class="divider"><span>new here?</span></div>

<div class="form-footer">
    <p>Create a free account — <a href="{{ route('register') }}">Register <i class="fas fa-arrow-up-right-from-square"></i></a></p>
</div>
@endsection
