@extends('layouts.teacher')

@section('title', 'Student Submissions')
@section('user-role', 'Teacher • Grading Queue')

@section('navigation')
    @include('partials.teacher-nav')
@endsection

@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/student-submissions.css') }}?v=2">
@endsection

@section('content')
@php
    $pendingSubmissions = $submissions->filter(function ($sub) {
        return $sub->status !== 'graded';
    });
    $gradedSubmissions = $submissions->filter(function ($sub) {
        return $sub->status === 'graded';
    });
    $gradedScores = $gradedSubmissions->map(function ($sub) {
        return $sub->score ? $sub->score->score : null;
    })->filter();
    $averageScore = $gradedScores->isNotEmpty()
        ? round($gradedScores->avg(), 1)
        : null;
    $totalSubmissions = $submissions->count();
@endphp

<div class="gq-workspace">
    <header class="gq-header">
        <div class="gq-header__main">
            <nav class="gq-crumb" aria-label="Breadcrumb">
                <span>Classroom</span>
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
                <span>Student record</span>
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
                <span>Submissions</span>
            </nav>

            <div class="gq-person">
                <div class="gq-avatar" aria-hidden="true">
                    @if($student->profile_picture)
                        <img src="{{ asset('storage/' . $student->profile_picture) }}" alt="">
                    @else
                        {{ strtoupper(substr($student->name, 0, 1)) }}
                    @endif
                </div>
                <div>
                    <p class="gq-overline">Student submissions</p>
                    <h1>{{ $student->name }}</h1>
                    <p class="gq-person__meta">
                        <span>{{ $student->email }}</span>
                        <span class="gq-dot" aria-hidden="true"></span>
                        <span>{{ $classroom->name }}</span>
                    </p>
                </div>
            </div>
        </div>

        <a href="{{ route('classroom.show', $classroom->id) }}" class="gq-back">
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
            Back to Class
        </a>
    </header>

    @if($submissions->isEmpty())
        <section class="gq-empty">
            <p class="gq-overline">Grading queue</p>
            <h2>No submissions yet</h2>
            <p>{{ $student->name }} hasn't submitted any assignments for this class yet.</p>
        </section>
    @else
        <section class="gq-overview" aria-label="Submission overview">
            <div class="gq-overview__copy">
                <p class="gq-overline">Grading queue</p>
                <h2>Recitation submissions</h2>
                <p>Review each take against the assigned verses and record a teacher grade.</p>
            </div>
            <div class="gq-metrics">
                <div class="gq-metric">
                    <strong>{{ $totalSubmissions }}</strong>
                    <span>Total</span>
                </div>
                <div class="gq-metric">
                    <strong>{{ $pendingSubmissions->count() }}</strong>
                    <span>Pending</span>
                </div>
                <div class="gq-metric">
                    <strong>{{ $gradedSubmissions->count() }}</strong>
                    <span>Graded</span>
                </div>
                <div class="gq-metric">
                    <strong>{{ $averageScore !== null ? number_format($averageScore, 1) . '%' : '—' }}</strong>
                    <span>Average</span>
                </div>
            </div>
        </section>

        <section class="gq-controls" aria-label="Filter submissions">
            <div class="gq-tabs" role="tablist" aria-label="Submission filters">
                <button type="button" class="gq-tab is-active" data-filter="all" onclick="filterSubmissions('all')">
                    All <span>{{ $totalSubmissions }}</span>
                </button>
                <button type="button" class="gq-tab" data-filter="pending" onclick="filterSubmissions('pending')">
                    Pending <span>{{ $pendingSubmissions->count() }}</span>
                </button>
                <button type="button" class="gq-tab" data-filter="graded" onclick="filterSubmissions('graded')">
                    Graded <span>{{ $gradedSubmissions->count() }}</span>
                </button>
            </div>

            <label class="gq-search" for="gqSearch">
                <i class="fas fa-search" aria-hidden="true"></i>
                <input type="search" id="gqSearch" placeholder="Search surah or verses" onkeyup="searchSubmissions()" autocomplete="off">
            </label>
        </section>

        <section class="gq-table" aria-label="Submission queue">
            <div class="gq-thead" aria-hidden="true">
                <span>Surah / Verses</span>
                <span>Submitted</span>
                <span>Due</span>
                <span>Status</span>
                <span>Score</span>
                <span>Review</span>
            </div>

            <div id="gqRows">
                @foreach($submissions as $submission)
                    @php
                        $isGraded = $submission->status === 'graded';
                        $dueDate = $submission->assignment->due_date
                            ? \Carbon\Carbon::parse($submission->assignment->due_date)
                            : null;
                        $isLate = $dueDate && $submission->created_at->gt($dueDate);
                        $surahName = $submission->assignment->surah
                            ?: ($submission->assignment->material ? $submission->assignment->material->title : 'Assignment');
                        $verseRange = '';
                        if ($submission->assignment->start_verse) {
                            $verseRange = (string) $submission->assignment->start_verse;
                            if ($submission->assignment->end_verse) {
                                $verseRange .= '–' . $submission->assignment->end_verse;
                            }
                        }
                        $teacherScore = $submission->score;
                        $scorePercent = $teacherScore && $submission->assignment->total_marks > 0
                            ? round(($teacherScore->score / $submission->assignment->total_marks) * 100, 1)
                            : null;

                        $statusLabel = match($submission->status) {
                            'graded' => 'Graded',
                            'pending_review' => 'Needs review',
                            'submitted', 'pending' => 'Pending review',
                            'late' => 'Late',
                            default => ucfirst((string) $submission->status),
                        };
                        $statusTone = match($submission->status) {
                            'graded' => 'mint',
                            'pending_review' => 'gold',
                            'late' => 'danger',
                            default => 'amber',
                        };
                    @endphp

                    <article class="gq-row"
                             data-filter-type="{{ $isGraded ? 'graded' : 'pending' }}"
                             data-search="{{ strtolower($surahName . ' ' . $verseRange) }}">
                        <div class="gq-cell gq-cell--title" data-label="Surah / Verses">
                            <span class="gq-surah">{{ $surahName }}</span>
                            @if($verseRange !== '')
                                <span class="gq-verses"><bdi dir="ltr">{{ $verseRange }}</bdi></span>
                            @endif
                            <span class="gq-kind">
                                @if($submission->audio_file_path)
                                    Voice
                                @elseif($submission->text_submission)
                                    Text
                                @else
                                    Submission
                                @endif
                            </span>
                        </div>

                        <div class="gq-cell" data-label="Submitted">
                            <span class="gq-value">{{ $submission->created_at->format('M d, Y h:i A') }}</span>
                            <span class="gq-sub">{{ $submission->created_at->diffForHumans() }}</span>
                        </div>

                        <div class="gq-cell" data-label="Due">
                            <span class="gq-value">{{ $dueDate ? $dueDate->format('M d, Y') : '—' }}</span>
                            @if($isLate)
                                <span class="gq-late">Past due</span>
                            @endif
                        </div>

                        <div class="gq-cell" data-label="Status">
                            <span class="gq-status gq-status--{{ $statusTone }}">{{ $statusLabel }}</span>
                        </div>

                        <div class="gq-cell gq-cell--score" data-label="Score">
                            <span class="gq-score">
                                {{ $isGraded && $teacherScore ? $teacherScore->score . '/' . $submission->assignment->total_marks : '—' }}
                            </span>
                            @if($isGraded && $scorePercent !== null)
                                <span class="gq-sub">{{ $scorePercent }}%</span>
                            @endif
                        </div>

                        <div class="gq-cell gq-cell--action" data-label="Review">
                            <a href="{{ route('teacher.submission.grade', $submission->id) }}" class="gq-action">
                                {{ $isGraded ? 'View details' : 'Review & Grade' }}
                                <i class="fas fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <p class="gq-no-results" id="gqNoResults" hidden>No submissions match this filter or search.</p>
        </section>
    @endif
</div>
@endsection

@section('extra-scripts')
<script>
    function filterSubmissions(type) {
        document.querySelectorAll('.gq-tab').forEach(function (tab) {
            tab.classList.toggle('is-active', tab.dataset.filter === type);
        });
        applyFilters();
    }

    function searchSubmissions() {
        applyFilters();
    }

    function applyFilters() {
        var activeTab = document.querySelector('.gq-tab.is-active');
        var type = activeTab ? activeTab.dataset.filter : 'all';
        var search = document.getElementById('gqSearch');
        var query = search ? search.value.toLowerCase().trim() : '';
        var rows = document.querySelectorAll('.gq-row');
        var visible = 0;

        rows.forEach(function (row) {
            var typeMatch = type === 'all' || row.dataset.filterType === type;
            var searchMatch = query === '' || (row.dataset.search || '').includes(query);
            var show = typeMatch && searchMatch;
            row.hidden = !show;
            if (show) visible++;
        });

        var empty = document.getElementById('gqNoResults');
        if (empty) empty.hidden = visible > 0;
    }

    document.addEventListener('DOMContentLoaded', applyFilters);
</script>
@endsection
