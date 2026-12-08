@extends(Auth::user()->role_id == 2 ? 'layouts.student' : 'layouts.teacher')

@section('title', $classroom->class_name)
@section('user-role', (auth()->user()->role_id == 3 ? 'Teacher' : 'Student') . ' · ' . $classroom->class_name)

@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/classroom-detail.css') }}?v=1">
@endsection

@section('content')
@php
    $isTeacher = auth()->user()->role_id == 3;

    // Teacher: pre-loaded submission aggregates per student.
    $studentStats = ($isTeacher && isset($students)) ? $students->keyBy('id') : collect();
    $totalSubmissions = $studentStats->sum('total_submissions_count');

    // One grouped query instead of N+1 lookups inside the loop.
    $submissionCounts = \App\Models\AssignmentSubmission::whereIn('assignment_id', $assignments->pluck('assignment_id'))
        ->selectRaw('assignment_id, COUNT(*) as total')
        ->groupBy('assignment_id')
        ->pluck('total', 'assignment_id');
@endphp

<div class="classroom-detail">

    {{-- Banner --}}
    <section class="cdetail-banner">
        <div class="cdetail-banner-inner">
            <div>
                <span class="cdetail-eyebrow"><i class="fas fa-chalkboard"></i> Classroom · Details</span>
                <h1 class="cdetail-title">{{ $classroom->class_name }}</h1>
                <p class="cdetail-desc">{{ $classroom->description ?: 'Manage your classroom students and assignments.' }}</p>
            </div>

            <div class="cdetail-actions">
                @if($isTeacher)
                    <a href="{{ route('classroom.index') }}" class="cdetail-btn cdetail-btn--ghost">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                    <a href="{{ route('classroom.edit', $classroom->id) }}" class="cdetail-btn cdetail-btn--ghost">
                        <i class="fas fa-pen"></i> Edit
                    </a>
                    <a href="{{ route('assignment.create', $classroom->id) }}" class="cdetail-btn cdetail-btn--primary">
                        <i class="fas fa-plus"></i> New assignment
                    </a>
                @else
                    <a href="{{ route('student.classes') }}" class="cdetail-btn cdetail-btn--primary">
                        <i class="fas fa-arrow-left"></i> Back to my classes
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- Metrics --}}
    <section class="cdetail-metrics" aria-label="Classroom overview">
        @if($isTeacher)
            <article class="cdetail-metric">
                <span class="cdetail-metric-icon"><i class="fas fa-users"></i></span>
                <div class="cdetail-metric-body">
                    <span class="cdetail-metric-value">{{ $classroom->students->count() }}</span>
                    <span class="cdetail-metric-label">Students enrolled</span>
                </div>
            </article>
            <article class="cdetail-metric">
                <span class="cdetail-metric-icon"><i class="fas fa-list-check"></i></span>
                <div class="cdetail-metric-body">
                    <span class="cdetail-metric-value">{{ $assignments->count() }}</span>
                    <span class="cdetail-metric-label">Assignments</span>
                </div>
            </article>
            <article class="cdetail-metric">
                <span class="cdetail-metric-icon"><i class="fas fa-file-lines"></i></span>
                <div class="cdetail-metric-body">
                    <span class="cdetail-metric-value">{{ $totalSubmissions }}</span>
                    <span class="cdetail-metric-label">Submissions</span>
                </div>
            </article>
            <article class="cdetail-metric">
                <span class="cdetail-metric-icon"><i class="fas fa-key"></i></span>
                <div class="cdetail-metric-body">
                    <span class="cdetail-metric-value cdetail-metric-value--gold">{{ $classroom->access_code }}</span>
                    <span class="cdetail-metric-label">Access code</span>
                </div>
            </article>
        @else
            @php $classTeacher = $classroom->teacher; @endphp
            <article class="cdetail-metric">
                <span class="cdetail-metric-icon"><i class="fas fa-chalkboard-user"></i></span>
                <div class="cdetail-metric-body">
                    <div class="cdetail-teacher">
                        @if($classTeacher && $classTeacher->user && $classTeacher->user->profile_picture_url)
                            <img src="{{ $classTeacher->user->profile_picture_url }}" alt="{{ $classTeacher->name }}" class="cdetail-teacher-avatar">
                        @else
                            <span class="cdetail-teacher-initial">{{ strtoupper(substr($classTeacher->name ?? 'T', 0, 1)) }}</span>
                        @endif
                        <span class="cdetail-teacher-name">{{ $classTeacher->name ?? '—' }}</span>
                    </div>
                    <span class="cdetail-metric-label">Your teacher</span>
                </div>
            </article>
            <article class="cdetail-metric">
                <span class="cdetail-metric-icon"><i class="fas fa-list-check"></i></span>
                <div class="cdetail-metric-body">
                    <span class="cdetail-metric-value">{{ $assignments->count() }}</span>
                    <span class="cdetail-metric-label">Assignments</span>
                </div>
            </article>
        @endif
    </section>

    {{-- Content --}}
    <div class="cdetail-grid {{ $isTeacher ? '' : 'cdetail-grid--single' }}">

        {{-- Students --}}
        @if($isTeacher)
            <section class="cdetail-panel">
                <div class="cdetail-panel-head">
                    <h2 class="cdetail-panel-title"><i class="fas fa-users"></i> Students</h2>
                    <span class="cdetail-badge">{{ $classroom->students->count() }}</span>
                </div>

                @if($classroom->students->count() > 0)
                    <div class="cdetail-list">
                        @foreach($classroom->students as $student)
                            @php
                                $stat = $studentStats->get($student->id);
                                $submissionCount = $stat ? (int) $stat->total_submissions_count : 0;
                            @endphp
                            <div class="cdetail-student">
                                <div class="cdetail-student-info">
                                    <span class="cdetail-avatar">{{ strtoupper(substr($student->name ?? 'S', 0, 1)) }}</span>
                                    <div class="cdetail-student-copy">
                                        <div class="cdetail-student-name">{{ $student->name }}</div>
                                        <div class="cdetail-student-email">{{ $student->email }}</div>
                                    </div>
                                </div>
                                <div class="cdetail-student-side">
                                    <span class="cdetail-chip">
                                        <i class="fas fa-file-lines"></i> {{ $submissionCount }} submission{{ $submissionCount != 1 ? 's' : '' }}
                                    </span>
                                    <a href="{{ route('teacher.student.submissions', ['classroom' => $classroom->id, 'student' => $student->id]) }}" class="cdetail-btn cdetail-btn--ghost cdetail-btn--sm">
                                        Review <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="cdetail-empty">
                        <span class="cdetail-empty-icon"><i class="fas fa-user-plus"></i></span>
                        <p class="cdetail-empty-title">No students enrolled yet</p>
                        <p class="cdetail-empty-text">Share the access code above to invite students into this classroom.</p>
                    </div>
                @endif
            </section>
        @endif

        {{-- Assignments --}}
        <section class="cdetail-panel">
            <div class="cdetail-panel-head">
                <h2 class="cdetail-panel-title"><i class="fas fa-list-check"></i> Assignments</h2>
                <span class="cdetail-badge">{{ $assignments->count() }}</span>
            </div>

            @if($assignments->count() > 0)
                <div class="cdetail-list">
                    @foreach($assignments as $assignment)
                        <div class="cdetail-assignment">
                            <span class="cdetail-assignment-icon"><i class="fas fa-book-open"></i></span>
                            <div class="cdetail-assignment-body">
                                <h3 class="cdetail-assignment-title">
                                    {{ $assignment->surah }} ({{ $assignment->start_verse }}{{ $assignment->end_verse ? '-' . $assignment->end_verse : '' }})
                                </h3>
                                <div class="cdetail-assignment-meta">
                                    <span><i class="far fa-calendar"></i> Due {{ \Carbon\Carbon::parse($assignment->due_date)->format('M d, Y') }}</span>
                                    @if($isTeacher)
                                        <span>
                                            <i class="fas fa-file-lines"></i>
                                            {{ $submissionCounts->get($assignment->assignment_id, 0) }} submission{{ $submissionCounts->get($assignment->assignment_id, 0) != 1 ? 's' : '' }}
                                        </span>
                                    @else
                                        @php $submitted = isset($submissions[$assignment->assignment_id]); @endphp
                                        <span class="{{ $submitted ? 'cdetail-status--yes' : 'cdetail-status--no' }}">
                                            <i class="fas fa-{{ $submitted ? 'check-circle' : 'hourglass-half' }}"></i>
                                            {{ $submitted ? 'Submitted' : 'Not submitted' }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <span class="cdetail-points">{{ $assignment->total_marks }} pts</span>
                            <div class="cdetail-assignment-actions">
                                <a href="{{ route('assignment.show', $assignment->assignment_id) }}" class="cdetail-btn cdetail-btn--ghost cdetail-btn--sm">View</a>
                                @if($isTeacher)
                                    <a href="{{ route('assignment.edit', $assignment->assignment_id) }}" class="cdetail-btn cdetail-btn--ghost cdetail-btn--sm">Edit</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="cdetail-empty">
                    <span class="cdetail-empty-icon"><i class="fas fa-clipboard-list"></i></span>
                    <p class="cdetail-empty-title">No assignments yet</p>
                    <p class="cdetail-empty-text">Create your first assignment to start tracking recitations.</p>
                    @if($isTeacher)
                        <a href="{{ route('assignment.create', $classroom->id) }}" class="cdetail-btn cdetail-btn--primary cdetail-btn--sm">
                            <i class="fas fa-plus"></i> New assignment
                        </a>
                    @endif
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
