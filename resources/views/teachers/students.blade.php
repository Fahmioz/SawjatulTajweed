@extends('layouts.teacher')

@section('title', 'My Students')
@section('user-role', 'Teacher · Student Management')

@section('navigation')
    @include('partials.teacher-nav')
@endsection

@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/students-page.css') }}?v=1">
@endsection

@section('content')
@php
    $studentCount    = $students->count();
    $classroomCount  = $classrooms->count();
    $enrollmentCount = $students->sum(function ($student) { return $student->classrooms->count(); });
    $levelCount      = $students->pluck('current_level')->filter()->unique()->count();
@endphp

<div class="students-page">

    {{-- Success alert --}}
    @if(session('success'))
        <div class="stl-alert">
            <i class="fas fa-circle-check"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Banner --}}
    <section class="stl-banner">
        <div class="stl-banner-inner">
            <span class="stl-eyebrow"><i class="fas fa-user-graduate"></i> Student management</span>
            <h1 class="stl-title">My Students</h1>
            <p class="stl-subtitle">
                <strong>{{ $studentCount }}</strong> student{{ $studentCount != 1 ? 's' : '' }} enrolled across
                <strong>{{ $classroomCount }}</strong> classroom{{ $classroomCount != 1 ? 's' : '' }}
            </p>
        </div>
    </section>

    {{-- Metrics --}}
    <section class="stl-metrics" aria-label="Student overview">
        <article class="stl-metric">
            <span class="stl-metric-icon"><i class="fas fa-user-graduate"></i></span>
            <div class="stl-metric-body">
                <span class="stl-metric-value">{{ $studentCount }}</span>
                <span class="stl-metric-label">Total students</span>
            </div>
        </article>
        <article class="stl-metric">
            <span class="stl-metric-icon"><i class="fas fa-chalkboard"></i></span>
            <div class="stl-metric-body">
                <span class="stl-metric-value">{{ $classroomCount }}</span>
                <span class="stl-metric-label">Classrooms</span>
            </div>
        </article>
        <article class="stl-metric">
            <span class="stl-metric-icon"><i class="fas fa-layer-group"></i></span>
            <div class="stl-metric-body">
                <span class="stl-metric-value">{{ $enrollmentCount }}</span>
                <span class="stl-metric-label">Enrollments</span>
            </div>
        </article>
        <article class="stl-metric">
            <span class="stl-metric-icon"><i class="fas fa-signal"></i></span>
            <div class="stl-metric-body">
                <span class="stl-metric-value">{{ $levelCount }}</span>
                <span class="stl-metric-label">Skill levels</span>
            </div>
        </article>
    </section>

    @if($studentCount > 0)
        {{-- Student cards --}}
        <div class="stl-grid">
            @foreach($students as $student)
                <article class="stl-card">
                    <div class="stl-card-head">
                        @if($student->user->profile_picture)
                            <img src="{{ Storage::url($student->user->profile_picture) }}"
                                 alt="{{ $student->user->name }}" class="stl-avatar">
                        @else
                            <span class="stl-avatar-initial">{{ strtoupper(substr($student->user->name, 0, 1)) }}</span>
                        @endif
                        <div class="stl-card-heading">
                            <h2 class="stl-name">{{ $student->user->name }}</h2>
                            <span class="stl-email"><i class="fas fa-envelope"></i> {{ $student->user->email }}</span>
                        </div>
                    </div>

                    <div class="stl-info">
                        <div class="stl-info-row">
                            <i class="fas fa-phone"></i>
                            <span class="stl-info-text">{{ $student->user->phone ?? $student->phone_number ?? 'No phone number' }}</span>
                        </div>
                        <div class="stl-info-row">
                            <i class="fas fa-signal"></i>
                            <span class="stl-level">{{ ucfirst($student->current_level ?? 'Beginner') }}</span>
                        </div>
                    </div>

                    <div>
                        <span class="stl-section-label">Enrolled classes</span>
                        @if($student->classrooms->count() > 0)
                            <div class="stl-chips">
                                @foreach($student->classrooms->take(4) as $classroom)
                                    <span class="stl-chip">
                                        <i class="fas fa-book-open"></i> {{ $classroom->class_name }}
                                    </span>
                                @endforeach
                                @if($student->classrooms->count() > 4)
                                    <span class="stl-chip stl-chip--more">+{{ $student->classrooms->count() - 4 }} more</span>
                                @endif
                            </div>
                        @else
                            <p class="stl-none">Not enrolled in any classes</p>
                        @endif
                    </div>

                    <a href="{{ route('teacher.student.profile', $student->id) }}" class="stl-btn stl-btn--primary">
                        <i class="fas fa-user-circle"></i> View Profile
                    </a>
                </article>
            @endforeach
        </div>
    @else
        <div class="stl-empty">
            <span class="stl-empty-icon"><i class="fas fa-user-graduate"></i></span>
            <h2 class="stl-empty-title">No students yet</h2>
            <p class="stl-empty-text">Students will appear here once they enroll in your classrooms.</p>
        </div>
    @endif
</div>
@endsection
