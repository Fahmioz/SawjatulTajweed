@extends('layouts.dashboard')

@section('title', 'Teacher Dashboard')
@section('user-role', 'Teacher · ' . $stats['total_classes'] . ' Classes')

@section('navigation')
    @include('partials.teacher-nav')
@endsection

@section('content')
@php
    $recentSubmissions = \App\Models\AssignmentSubmission::whereHas('assignment.classroom', function($q) {
        $q->where('teacher_id', Auth::id());
    })->where('status', 'pending_review')->with('student.user', 'assignment.material', 'assignment.classroom')->latest()->take(10)->get();
@endphp
<div class="teacher-dashboard">
    <section class="teacher-intro">
        <div><span class="dash-eyebrow">TEACHING OVERVIEW</span><h2>Good to see you,<br><em>{{ $teacher->name }}</em>.</h2><p>Your classroom is a place for small, meaningful progress.</p></div>
        <div class="teacher-quick-links"><a href="{{ route('classroom.create') }}"><i class="fas fa-plus"></i> New class</a><a href="{{ route('materials.create') }}"><i class="fas fa-arrow-up-from-bracket"></i> Add material</a></div>
    </section>

    <div class="teacher-metrics">
        <div class="teacher-lead-metric"><span class="dash-eyebrow">YOUR REACH</span><strong>{{ $stats['total_students'] }}</strong><p>students learning with you</p><i class="fas fa-users"></i></div>
        <div><span class="metric-icon"><i class="fas fa-chalkboard"></i></span><b>{{ $stats['total_classes'] }}</b><small>Active classes</small></div>
        <div><span class="metric-icon"><i class="fas fa-list-check"></i></span><b>{{ $stats['total_assignments'] }}</b><small>Assignments set</small></div>
        <div><span class="metric-icon"><i class="fas fa-book"></i></span><b>{{ $stats['total_materials'] }}</b><small>Materials shared</small></div>
    </div>

    <section class="teacher-review-panel">
        <div class="panel-heading"><div><span class="dash-eyebrow">NEEDS YOUR ATTENTION</span><h3>Review queue</h3></div><a href="{{ route('students.list') }}">View students</a></div>
        @forelse($recentSubmissions as $submission)
            @php
                $assignment = $submission->assignment;
                $assignmentName = trim(($assignment->surah ?? '') . ' ' . ($assignment->start_verse ?? '') . ($assignment->end_verse ? '-' . $assignment->end_verse : ''));
                $assignmentName = $assignmentName ?: ($assignment->material->title ?? 'Assignment');
                $studentName = $submission->student?->name ?? $submission->student?->user?->name ?? 'Student';
            @endphp
            <div class="review-row">
                <span class="review-avatar">{{ strtoupper(substr($studentName, 0, 2)) }}</span>
                <span class="review-person"><b>{{ $studentName }}</b><small>{{ Str::limit($assignmentName, 34) }} · {{ $submission->created_at->diffForHumans() }}</small></span>
                <a href="{{ route('teacher.submission.grade', $submission->id) }}" class="review-action">Review <i class="fas fa-arrow-right"></i></a>
            </div>
        @empty
            <div class="dash-empty"><i class="fas fa-check-double"></i><p>Everything is caught up.</p><small>New submissions will appear here.</small></div>
        @endforelse
    </section>
</div>
@endsection
