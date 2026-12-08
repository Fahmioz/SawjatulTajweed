@extends('layouts.auth-modal')

@section('title', 'Forgot Password')

@section('modal-content')
<div class="form-head">
    <span class="eyebrow">Account recovery</span>
    <h2 class="form-title">Reset <span class="grad">password.</span></h2>
    <p class="form-sub">Enter your registered email and we'll send you a reset link.</p>
</div>

@if (session('status'))
    <div class="status-msg">
        {{ session('status') }}
    </div>
@endif

<form method="POST" action="{{ route('password.email') }}">
    @csrf

    <div class="form-group">
        <label for="email">Email Address</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
        @error('email')
            <div class="error-message">{{ $message }}</div>
        @enderror
    </div>

    <button type="submit" class="submit-btn">Send Password Reset Link</button>
</form>

<div class="form-footer">
    <p>Remembered your password? <a href="{{ route('login') }}">Back to Login</a></p>
</div>
@endsection
