@extends('layouts.student')

@section('title', 'Student Dashboard')
@section('user-role', 'Student · Learning Portal')

@section('navigation')
    @include('partials.student-nav')
@endsection

@section('content')
<div class="student-dashboard">
    <section class="student-intro">
        <div>
            <span class="dash-eyebrow">YOUR RECITATION SPACE</span>
            <h2>Assalamu'alaikum,<br><em>{{ $student->name }}</em>.</h2>
            <p>Keep your practice close, consistent, and intentional.</p>
        </div>
        <a class="dash-primary-action" href="{{ route('student.practice') }}"><i class="fas fa-microphone"></i> Begin a practice</a>
    </section>

    <section class="student-focus">
        <div class="focus-copy">
            <span class="dash-eyebrow">TODAY'S FOCUS</span>
            <h3>One clear session<br>is enough for today.</h3>
            <p>Build your rhythm with a short recitation, then review what your voice is teaching you.</p>
            <a href="{{ route('student.memorization') }}">Open memorization <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="focus-number"><strong>{{ number_format($averageScore, 0) }}</strong><span>average<br>score</span></div>
    </section>

    <div class="student-metrics">
        <div><span class="metric-icon"><i class="fas fa-layer-group"></i></span><b>{{ $enrolledClassesCount }}</b><small>Enrolled classes</small></div>
        <div><span class="metric-icon"><i class="fas fa-hourglass-half"></i></span><b>{{ $pendingAssignments }}</b><small>To complete</small></div>
        <div><span class="metric-icon"><i class="fas fa-circle-check"></i></span><b>{{ $completedAssignments }}</b><small>Completed</small></div>
    </div>

    <div class="student-columns">
        <section class="dash-panel">
            <div class="panel-heading"><div><span class="dash-eyebrow">YOUR LEARNING</span><h3>Classes in motion</h3></div><a href="{{ route('student.classes') }}">View all</a></div>
            @forelse($student->classrooms->sortByDesc('pivot.date_joined')->take(4) as $classroom)
                <a href="{{ route('classroom.show', $classroom->id) }}" class="student-list-row">
                    <span class="row-symbol"><i class="fas fa-book-open"></i></span>
                    <span><b>{{ $classroom->class_name }}</b><small>{{ $classroom->teacher->name }} · {{ $classroom->assignments->count() }} assignments</small></span>
                    <i class="fas fa-arrow-up-right-from-square row-arrow"></i>
                </a>
            @empty
                <div class="dash-empty"><i class="fas fa-compass"></i><p>Your first class is waiting.</p><a href="{{ route('student.classes') }}">Browse classes</a></div>
            @endforelse
        </section>

        <section class="dash-panel">
            <div class="panel-heading"><div><span class="dash-eyebrow">RECENT FEEDBACK</span><h3>Latest grades</h3></div><a href="{{ route('student.progress') }}">Progress</a></div>
            @php
                $gradedAssignmentIds = $gradedAssignmentIds ?? $student->submissions
                    ->filter(function ($submission) {
                        return ($submission->status ?? '') === 'graded';
                    })
                    ->pluck('assignment_id')
                    ->unique();

                $gradedScores = $student->scores->filter(function ($score) use ($gradedAssignmentIds) {
                    return $gradedAssignmentIds->contains($score->assignment_id);
                });
            @endphp
            @forelse($gradedScores->sortByDesc('created_at')->take(4) as $score)
                @php $scoreTone = $score->score >= 80 ? 'good' : ($score->score >= 60 ? 'mid' : 'low'); @endphp
                <div class="student-list-row grade-row">
                    <span class="row-symbol {{ $scoreTone }}"><i class="fas fa-star"></i></span>
                    <span><b>{{ Str::limit($score->assignment->title ?? 'Assignment', 28) }}</b><small>{{ $score->created_at->diffForHumans() }}</small></span>
                    <strong class="grade-number {{ $scoreTone }}">{{ number_format($score->score, 0) }}%</strong>
                </div>
            @empty
                <div class="dash-empty"><i class="fas fa-seedling"></i><p>Your first result will appear here.</p></div>
            @endforelse
        </section>
    </div>
</div>
@endsection
