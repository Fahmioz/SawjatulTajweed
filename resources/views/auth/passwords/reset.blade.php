@extends('layouts.auth-modal')

@section('title', 'Set New Password')

@section('modal-content')
<div class="form-head">
    <span class="eyebrow">Almost there</span>
    <h2 class="form-title">Set a new <span class="grad">password.</span></h2>
    <p class="form-sub">Choose a fresh password for your SawtulTajweed account.</p>
</div>

<form method="POST" action="{{ route('password.update') }}">
    @csrf

    <input type="hidden" name="token" value="{{ $token }}">

    <div class="form-group">
        <label for="email">Email Address</label>
        <input id="email" type="email" name="email" value="{{ $email ?? old('email') }}" required autocomplete="email" autofocus>
        @error('email')
            <div class="error-message">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="password">New Password</label>
        <input id="password" type="password" name="password" required autocomplete="new-password">
        @error('password')
            <div class="error-message">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="password-confirm">Confirm New Password</label>
        <input id="password-confirm" type="password" name="password_confirmation" required autocomplete="new-password">
    </div>

    <button type="submit" class="submit-btn">Reset Password</button>
</form>

<div class="form-footer">
    <p>Need to request another link? <a href="{{ route('password.request') }}">Back to Forgot Password</a></p>
</div>
@endsection
