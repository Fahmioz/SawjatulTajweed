@extends('layouts.student')

@section('title', 'My Profile')
@section('user-role', 'Account details')

@section('content')
@php
    $displayName = $user->name ?? 'Learner';
    $studentName = $student->name ?? $displayName;
    $currentLevel = $student->current_level ?? 'Beginner';
    $joinedAt = $user->created_at;
@endphp

<div class="student-page profile-page">
    <header class="student-page-header">
        <div>
            <span class="student-page-eyebrow">YOUR ACCOUNT</span>
            <h2>Profile</h2>
            <p>Review your learning account and personal details.</p>
        </div>
        <a href="{{ route('student.dashboard') }}" class="btn-secondary" data-page-loader>
            <i class="fas fa-arrow-left"></i> Dashboard
        </a>
    </header>

    <section class="profile-hero">
        <div class="sp-avatar profile-avatar" aria-hidden="true">
            @if($user->profile_picture_url)
                <img src="{{ $user->profile_picture_url }}" alt="">
            @else
                {{ strtoupper(substr($displayName, 0, 2)) }}
            @endif
        </div>
        <div>
            <h3>{{ $studentName }}</h3>
            <p>{{ $user->email }}</p>
            <span class="stat-badge"><i class="fas fa-graduation-cap"></i> {{ $currentLevel }}</span>
        </div>
    </section>

    <div class="profile-grid">
        <section class="modern-card profile-card">
            <div class="section-header profile-section-header">
                <div class="icon-badge"><i class="fas fa-user"></i></div>
                <div><h3 class="section-title">Personal details</h3><p>Information on your student profile</p></div>
            </div>
            <dl class="profile-details">
                <div><dt>Display name</dt><dd>{{ $studentName }}</dd></div>
                <div><dt>Email address</dt><dd>{{ $user->email }}</dd></div>
                <div><dt>Phone</dt><dd>{{ $user->phone ?: 'Not added' }}</dd></div>
                <div><dt>Role</dt><dd>Student</dd></div>
                <div><dt>Learning level</dt><dd>{{ $currentLevel }}</dd></div>
                <div><dt>Member since</dt><dd>{{ $joinedAt ? $joinedAt->format('M d, Y') : 'Not available' }}</dd></div>
            </dl>
        </section>

        <section class="modern-card profile-card">
            <div class="section-header profile-section-header">
                <div class="icon-badge"><i class="fas fa-compass"></i></div>
                <div><h3 class="section-title">Quick links</h3><p>Continue your learning</p></div>
            </div>
            <nav class="profile-links" aria-label="Profile quick links">
                <a href="{{ route('student.practice') }}" data-page-loader><i class="fas fa-microphone"></i><span><strong>Practice</strong><small>Recite and receive feedback</small></span><i class="fas fa-chevron-right"></i></a>
                <a href="{{ route('student.progress') }}" data-page-loader><i class="fas fa-chart-line"></i><span><strong>Progress</strong><small>Review your accuracy and focus areas</small></span><i class="fas fa-chevron-right"></i></a>
                <a href="{{ route('materials.index') }}" data-page-loader><i class="fas fa-book-open"></i><span><strong>Materials</strong><small>Open Tajweed references</small></span><i class="fas fa-chevron-right"></i></a>
                <a href="{{ route('student.memorization') }}" data-page-loader><i class="fas fa-brain"></i><span><strong>Memorization</strong><small>Track Quranic verses</small></span><i class="fas fa-chevron-right"></i></a>
            </nav>
            <form action="{{ route('logout') }}" method="POST" class="profile-signout" data-page-loader>
                @csrf
                <button type="submit" class="btn-secondary"><i class="fas fa-arrow-right-from-bracket"></i> Sign out</button>
            </form>
        </section>
    </div>
</div>
@endsection
