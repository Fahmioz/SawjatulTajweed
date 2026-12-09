@extends('layouts.student')

@section('title', 'My Progress')
@section('user-role', 'Learning analytics')

@section('content')
<div class="student-page progress-rebuild">
    <header class="student-page-header">
        <div>
            <span class="student-page-eyebrow">LEARNING ANALYTICS</span>
            <h2>Progress</h2>
            <p>Your teacher-assigned grades remain the authoritative assignment results.</p>
        </div>
    </header>

    <section class="stats-grid progress-stats" aria-label="Learning totals">
        <div class="stat-card">
            <span class="stat-icon"><i class="fas fa-microphone"></i></span>
            <div class="stat-value">{{ $practiceAttempts }}</div>
            <div class="stat-label">Practice recordings</div>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><i class="fas fa-file-audio"></i></span>
            <div class="stat-value">{{ $assignmentSubmissions }}</div>
            <div class="stat-label">Assignment submissions</div>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><i class="fas fa-user-check"></i></span>
            <div class="stat-value">{{ $gradedAssignments }}</div>
            <div class="stat-label">Teacher-graded assignments</div>
        </div>
        <div class="stat-card">
            <span class="stat-icon"><i class="fas fa-chart-line"></i></span>
            <div class="stat-value">
                {{ $averageTeacherGrade === null ? '—' : number_format($averageTeacherGrade, 1) . '%' }}
            </div>
            <div class="stat-label">Average teacher grade</div>
        </div>
    </section>

    <section class="modern-card progress-panel" role="note">
        <div class="section-header">
            <div class="icon-badge"><i class="fas fa-wave-square"></i></div>
            <div>
                <h3 class="section-title">Automatic Tajweed scores are paused</h3>
                <p>Quran Lab practice signals are currently unverified.</p>
            </div>
        </div>
        <p>
            The app does not turn these signals into accuracy scores, rule rankings,
            or grades. Review a recording's available feedback as a practice aid,
            and use your teacher's feedback for assessment.
        </p>
    </section>
</div>
@endsection
