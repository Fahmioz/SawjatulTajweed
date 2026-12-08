@extends('layouts.teacher')

@section('title', 'Student Profile')
@section('user-role', 'Teacher · Student Profile')

@section('navigation')
    @include('partials.teacher-nav')
@endsection

@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/student-profile.css') }}?v=1">
@endsection

@section('content')
<div class="student-profile-page">

    {{-- Profile banner --}}
    <section class="stup-banner">
        <div class="stup-banner-inner">
            <div class="stup-identity">
                @if($student->user->profile_picture)
                    <img src="{{ Storage::url($student->user->profile_picture) }}"
                         alt="{{ $student->user->name }}" class="stup-avatar">
                @else
                    <span class="stup-avatar-initial">{{ strtoupper(substr($student->user->name, 0, 1)) }}</span>
                @endif
                <div>
                    <h1 class="stup-name">{{ $student->user->name }}</h1>
                    <div class="stup-meta">
                        <span class="stup-meta-item"><i class="fas fa-envelope"></i> {{ $student->user->email }}</span>
                        @if($student->phone_number)
                            <span class="stup-meta-item"><i class="fas fa-phone"></i> {{ $student->phone_number }}</span>
                        @endif
                    </div>
                </div>
            </div>
            <a href="{{ route('students.list') }}" class="stup-btn stup-btn--ghost">
                <i class="fas fa-arrow-left"></i> Back to My Students
            </a>
        </div>
    </section>

    {{-- Stats --}}
    <section class="stup-panel" aria-label="Student overview">
        <div class="stup-panel-head">
            <h2 class="stup-panel-title"><i class="fas fa-chart-pie"></i> Overview</h2>
        </div>
        <div class="stup-stats">
            <div class="stup-stat">
                <span class="stup-stat-icon"><i class="fas fa-calendar"></i></span>
                <div class="stup-stat-body">
                    <span class="stup-stat-label">Member since</span>
                    <span class="stup-stat-value">{{ $student->user->created_at->format('M d, Y') }}</span>
                </div>
            </div>
            <div class="stup-stat">
                <span class="stup-stat-icon"><i class="fas fa-chalkboard"></i></span>
                <div class="stup-stat-body">
                    <span class="stup-stat-label">Enrolled classes</span>
                    <span class="stup-stat-value stup-stat-value--gold">{{ $student->classrooms->count() }} classes</span>
                </div>
            </div>
            @if(isset($student->progress))
                <div class="stup-stat">
                    <span class="stup-stat-icon"><i class="fas fa-chart-line"></i></span>
                    <div class="stup-stat-body">
                        <span class="stup-stat-label">Overall progress</span>
                        <span class="stup-stat-value stup-stat-value--mint">{{ $student->progress }}%</span>
                    </div>
                </div>
            @endif
            <div class="stup-stat">
                <span class="stup-stat-icon"><i class="fas fa-signal"></i></span>
                <div class="stup-stat-body">
                    <span class="stup-stat-label">Skill level</span>
                    <span class="stup-stat-value">{{ $student->level ?? 'Beginner' }}</span>
                </div>
            </div>
        </div>

        @if($student->bio || $student->learning_goals)
            <div class="stup-about">
                @if($student->bio)
                    <div class="stup-about-block">
                        <h3 class="stup-about-title"><i class="fas fa-circle-info"></i> About</h3>
                        <p class="stup-about-text">{{ $student->bio }}</p>
                    </div>
                @endif
                @if($student->learning_goals)
                    <div class="stup-about-block">
                        <h3 class="stup-about-title"><i class="fas fa-bullseye"></i> Learning goals</h3>
                        <p class="stup-about-text">{{ $student->learning_goals }}</p>
                    </div>
                @endif
            </div>
        @endif
    </section>

    {{-- Enrolled classes --}}
    @if($student->classrooms->count() > 0)
        <section class="stup-panel">
            <div class="stup-panel-head">
                <h2 class="stup-panel-title"><i class="fas fa-chalkboard-teacher"></i> Enrolled Classes</h2>
                <span class="stup-badge">{{ $student->classrooms->count() }}</span>
            </div>
            <div class="stup-classes">
                @foreach($student->classrooms as $classroom)
                    <a href="{{ route('classroom.show', $classroom->id) }}" class="stup-class">
                        <span class="stup-class-icon"><i class="fas fa-book-open"></i></span>
                        <div class="stup-class-body">
                            <h3 class="stup-class-name">{{ $classroom->class_name }}</h3>
                            <p class="stup-class-desc">{{ $classroom->description ?: 'No description' }}</p>
                            <span class="stup-class-meta">
                                <i class="fas fa-calendar"></i> Joined: {{ $classroom->pivot->date_joined ?? 'N/A' }}
                            </span>
                        </div>
                        <i class="fas fa-arrow-up-right-from-square stup-class-arrow"></i>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Recent submissions --}}
    @if(isset($submissions) && $submissions->count() > 0)
        <section class="stup-panel">
            <div class="stup-panel-head">
                <h2 class="stup-panel-title"><i class="fas fa-chart-bar"></i> Recent Submissions</h2>
                <span class="stup-badge">{{ $submissions->count() }}</span>
            </div>
            <div class="stup-subs">
                @foreach($submissions->take(5) as $submission)
                    <div class="stup-sub">
                        <div class="stup-sub-body">
                            <h3 class="stup-sub-title">
                                {{ $submission->assignment->surah ?? $submission->assignment->title ?? 'Assignment' }}
                            </h3>
                            <span class="stup-sub-meta">
                                <i class="fas fa-clock"></i> {{ $submission->created_at->format('M d, Y g:i A') }}
                            </span>
                        </div>
                        @if($submission->grade)
                            <span class="stup-grade {{ $submission->grade >= 80 ? 'stup-grade--high' : 'stup-grade--low' }}">
                                {{ $submission->grade }}%
                            </span>
                        @else
                            <span class="stup-grade stup-grade--pending">Pending</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
