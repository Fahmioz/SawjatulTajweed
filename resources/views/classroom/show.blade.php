@extends(Auth::user()->role_id == 2 ? 'layouts.student' : 'layouts.teacher')

@section('title', $classroom->class_name)
@section('user-role', (auth()->user()->role_id == 3 ? 'Teacher' : 'Student') . ' · ' . $classroom->class_name)

@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/classroom-detail.css') }}?v=3">
    <link rel="stylesheet" href="{{ asset('css/student-assignment-modal.css') }}?v=2">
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
    <section class="cdetail-metrics {{ $isTeacher ? 'cdetail-metrics--teacher' : 'cdetail-metrics--student' }}" aria-label="Classroom overview">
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
    <section class="cdetail-panel cdetail-unified">
        <div class="cdetail-unified__head">
            <div class="cdetail-tabs" role="tablist" aria-label="Classroom records">
                <button type="button" class="cdetail-tab is-active" data-tab="assignments" role="tab" aria-selected="true" aria-controls="cdetail-tab-assignments">
                    Assignments <span>{{ $assignments->count() }}</span>
                </button>
                @if($isTeacher)
                    <button type="button" class="cdetail-tab" data-tab="students" role="tab" aria-selected="false" aria-controls="cdetail-tab-students">
                        Students <span>{{ $classroom->students->count() }}</span>
                    </button>
                @endif
            </div>
            @if($isTeacher)
                <a href="{{ route('assignment.create', $classroom->id) }}" class="cdetail-btn cdetail-btn--primary cdetail-btn--sm">
                    <i class="fas fa-plus"></i> New assignment
                </a>
            @endif
        </div>

        <div class="cdetail-tab-panel is-active" id="cdetail-tab-assignments" data-tab-panel="assignments" role="tabpanel">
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
                                        @php
                                            $cardSubmission = $submissions[$assignment->assignment_id] ?? null;
                                            $cardGraded = $cardSubmission && ($cardSubmission->status ?? '') === 'graded';
                                        @endphp
                                        <span class="{{ $cardSubmission ? 'cdetail-status--yes' : 'cdetail-status--no' }}">
                                            <i class="fas fa-{{ !$cardSubmission ? 'hourglass-half' : ($cardGraded ? 'check-circle' : 'clock') }}"></i>
                                            {{ !$cardSubmission ? 'Not submitted' : ($cardGraded ? 'Graded' : 'Pending review') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <span class="cdetail-points">{{ $assignment->total_marks }} pts</span>
                            <div class="cdetail-assignment-actions">
                                @if($isTeacher)
                                    <a href="{{ route('assignment.show', $assignment->assignment_id) }}" class="cdetail-btn cdetail-btn--ghost cdetail-btn--sm">View</a>
                                    <a href="{{ route('assignment.edit', $assignment->assignment_id) }}" class="cdetail-btn cdetail-btn--ghost cdetail-btn--sm">Edit</a>
                                    <form method="POST" action="{{ route('assignment.destroy', $assignment->assignment_id) }}" onsubmit="return confirm('Delete this assignment? Student submissions for it will also be removed. This cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="cdetail-btn cdetail-btn--ghost cdetail-btn--sm cdetail-btn--danger">
                                            <i class="fas fa-trash" aria-hidden="true"></i> Delete
                                        </button>
                                    </form>
                                @else
                                    <button type="button" class="cdetail-btn cdetail-btn--ghost cdetail-btn--sm" data-open-assignment-modal="student-assignment-modal-{{ $assignment->assignment_id }}" aria-haspopup="dialog">View</button>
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
        </div>

        @if($isTeacher)
            <div class="cdetail-tab-panel" id="cdetail-tab-students" data-tab-panel="students" role="tabpanel" hidden>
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
            </div>
        @endif
    </section>
</div>

<script>
    (function () {
        var tabs = document.querySelectorAll('.cdetail-tab');
        var panels = document.querySelectorAll('.cdetail-tab-panel');
        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                var name = tab.dataset.tab;
                tabs.forEach(function (item) {
                    var active = item === tab;
                    item.classList.toggle('is-active', active);
                    item.setAttribute('aria-selected', active ? 'true' : 'false');
                });
                panels.forEach(function (panel) {
                    var active = panel.dataset.tabPanel === name;
                    panel.hidden = !active;
                    panel.classList.toggle('is-active', active);
                });
            });
        });
    })();
</script>

{{-- Student-only assignment details: view in place instead of leaving the classroom. --}}
@if(!$isTeacher)
    @foreach($assignments as $assignment)
        @php
            $modalSubmission = $submissions[$assignment->assignment_id] ?? null;
            $modalId = 'student-assignment-modal-' . $assignment->assignment_id;
            $modalTitleId = $modalId . '-title';
            $expectedRecitation = (string) ($assignment->expected_recitation ?? '');
            $hasTajweedMarkup = str_contains($expectedRecitation, '<tajweed') || str_contains($expectedRecitation, '<span class=end');
            $modalIsGraded = $modalSubmission && ($modalSubmission->status ?? '') === 'graded';
            $modalEditingClosed = $modalSubmission && !empty($assignment->due_date) && now()->greaterThan($assignment->due_date);
            $modalStatusLabel = !$modalSubmission ? 'Not submitted' : ($modalIsGraded ? 'Graded' : 'Pending review');
        @endphp

        <div class="student-assignment-modal" id="{{ $modalId }}" role="dialog" aria-modal="true" aria-labelledby="{{ $modalTitleId }}" hidden>
            <div class="student-assignment-modal__backdrop" data-close-assignment-modal aria-hidden="true"></div>
            <section class="student-assignment-modal__panel" aria-label="Assignment details">
                <header class="student-assignment-modal__header">
                    <div class="student-assignment-modal__heading">
                        <span class="student-assignment-modal__eyebrow"><i class="fas fa-book-quran" aria-hidden="true"></i> Assignment details</span>
                        <h2 id="{{ $modalTitleId }}">
                            {{ $assignment->surah ? $assignment->surah . ' ' . $assignment->start_verse . '-' . ($assignment->end_verse ?? $assignment->start_verse) : 'Assignment' }}
                        </h2>
                        <p>{{ $classroom->class_name }} · {{ $assignment->total_marks }} points</p>
                    </div>
                    <button type="button" class="student-assignment-modal__close" data-close-assignment-modal aria-label="Close assignment details">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                </header>

                <div class="student-assignment-modal__body">
                    <section class="student-assignment-modal__section" aria-labelledby="{{ $modalId }}-overview">
                        <h3 id="{{ $modalId }}-overview"><i class="fas fa-circle-info" aria-hidden="true"></i> Assigned Quran Verse</h3>
                        <div class="student-assignment-modal__summary-grid">
                            <div><span>Surah</span><strong>{{ $assignment->surah ?: 'Assignment' }}</strong></div>
                            <div><span>Ayat From</span><strong>{{ $assignment->start_verse ?? 'N/A' }}</strong></div>
                            <div><span>Ayat To</span><strong>{{ $assignment->end_verse ?? $assignment->start_verse ?? 'N/A' }}</strong></div>
                            <div><span>Due Date</span><strong>{{ \Carbon\Carbon::parse($assignment->due_date)->format('F d, Y h:i A') }}</strong></div>
                            <div><span>Total Marks</span><strong>{{ $assignment->total_marks }} points</strong></div>
                            <div><span>Submission Type</span><strong>{{ $assignment->is_voice_submission ? 'Voice Recording' : 'Text Submission' }}</strong></div>
                            <div><span>Status</span><strong>{{ $modalStatusLabel }}</strong></div>
                        </div>
                    </section>

                    @if($expectedRecitation !== '')
                        <section class="student-assignment-modal__section" aria-labelledby="{{ $modalId }}-quran">
                            <h3 id="{{ $modalId }}-quran"><i class="fas fa-language" aria-hidden="true"></i> Expected Arabic Text</h3>
                            <div class="student-assignment-modal__quran" dir="rtl" lang="ar">
                                @if($hasTajweedMarkup)
                                    {!! $expectedRecitation !!}
                                @else
                                    {!! nl2br(e($expectedRecitation)) !!}
                                @endif
                            </div>
                        </section>
                    @endif

                    @if($assignment->reference_audio_url)
                        <section class="student-assignment-modal__section" aria-labelledby="{{ $modalId }}-reference-audio">
                            <h3 id="{{ $modalId }}-reference-audio"><i class="fas fa-headphones" aria-hidden="true"></i> Reference Audio (Sheikh Alafasy)</h3>
                            <audio controls preload="metadata" class="student-assignment-modal__audio" aria-label="Reference recitation audio">
                                @if(str_starts_with($assignment->reference_audio_url, 'references/'))
                                    <source src="{{ Storage::url($assignment->reference_audio_url) }}" type="audio/mpeg">
                                @else
                                    <source src="{{ $assignment->reference_audio_url }}" type="audio/mpeg">
                                @endif
                                Your browser does not support the audio element.
                            </audio>
                        </section>
                    @endif

                    @if($assignment->instructions)
                        <section class="student-assignment-modal__section" aria-labelledby="{{ $modalId }}-instructions">
                            <h3 id="{{ $modalId }}-instructions"><i class="fas fa-clipboard-list" aria-hidden="true"></i> Instructions</h3>
                            <p class="student-assignment-modal__text">{{ $assignment->instructions }}</p>
                        </section>
                    @endif

                    @if($assignment->material)
                        <section class="student-assignment-modal__section" aria-labelledby="{{ $modalId }}-materials">
                            <h3 id="{{ $modalId }}-materials"><i class="fas fa-book-open" aria-hidden="true"></i> Reference Materials</h3>
                            <p class="student-assignment-modal__material-title">{{ $assignment->material->title }}</p>
                            @if($assignment->material->items && $assignment->material->items->count() > 0)
                                <div class="student-assignment-modal__materials">
                                    @foreach($assignment->material->items as $item)
                                        @if($item->type === 'youtube' && $item->path)
                                            @php
                                                preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $item->path, $ytMatch);
                                                $videoId = $ytMatch[1] ?? null;
                                            @endphp
                                            @if($videoId)
                                                <iframe src="https://www.youtube.com/embed/{{ $videoId }}" title="{{ $item->title ?: 'Reference video' }}" loading="lazy" allowfullscreen></iframe>
                                            @endif
                                        @elseif(in_array($item->type, ['file','image']) && $item->path)
                                            <a href="{{ asset('storage/' . $item->path) }}" target="_blank" rel="noopener" class="student-assignment-modal__material-link">
                                                <i class="fas fa-file-pdf" aria-hidden="true"></i><span>{{ $item->title ?: basename($item->path) }}</span>
                                            </a>
                                        @elseif($item->type === 'url' && $item->path)
                                            <a href="{{ $item->path }}" target="_blank" rel="noopener" class="student-assignment-modal__material-link">
                                                <i class="fas fa-link" aria-hidden="true"></i><span>{{ $item->title ?: $item->path }}</span>
                                            </a>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <p class="student-assignment-modal__muted">No items attached to this material.</p>
                            @endif
                            <a href="{{ route('student.material.show', ['id' => $assignment->material->material_id, 'from' => 'assignment', 'assignment' => $assignment->assignment_id]) }}" class="student-assignment-modal__material-link">
                                <i class="fas fa-arrow-right" aria-hidden="true"></i><span>View Full Material</span>
                            </a>
                        </section>
                    @endif

                    <section class="student-assignment-modal__section" aria-labelledby="{{ $modalId }}-submission">
                        <h3 id="{{ $modalId }}-submission"><i class="fas fa-check-circle" aria-hidden="true"></i> Your Submission</h3>
                        @if($modalSubmission)
                            <div class="student-assignment-modal__summary-grid">
                                <div><span>Submitted At</span><strong>{{ $modalSubmission->submitted_at ? $modalSubmission->submitted_at->format('F d, Y h:i A') : 'Processing...' }}</strong></div>
                                <div><span>Status</span><strong>{{ $modalIsGraded ? 'Graded' : 'Pending review' }}</strong></div>
                                @if($modalIsGraded && $modalSubmission->score)
                                    <div><span>Teacher Score</span><strong>{{ $modalSubmission->score->score ?? 'Not graded' }} / {{ $assignment->total_marks }}</strong></div>
                                @endif
                            </div>
                            @if(!$modalIsGraded)
                                <p class="student-assignment-modal__pending">
                                    <i class="fas fa-hourglass-half" aria-hidden="true"></i>
                                    Your recitation is waiting for your teacher to mark it. No grade or teacher feedback is shown yet.
                                </p>
                            @endif

                            @if($modalSubmission->audio_file_path)
                                <audio controls preload="metadata" class="student-assignment-modal__audio" aria-label="Your submitted recording">
                                    <source src="{{ Storage::url($modalSubmission->audio_file_path) }}">
                                    Your browser does not support the audio element.
                                </audio>
                            @endif

                            @if($modalSubmission->transcription)
                                <div class="student-assignment-modal__transcription" dir="rtl" lang="ar">{{ $modalSubmission->transcription }}</div>
                            @endif

                            @if($modalIsGraded && $modalSubmission->score && !empty($modalSubmission->score->feedback))
                                <div class="student-assignment-modal__feedback">
                                    <strong>Teacher Feedback</strong>
                                    <p>{{ $modalSubmission->score->feedback }}</p>
                                </div>
                            @endif

                            @if($modalEditingClosed)
                                <p class="student-assignment-modal__pending">
                                    <i class="fas fa-lock" aria-hidden="true"></i>
                                    The due date has passed, so this submission can no longer be edited or removed.
                                </p>
                            @else
                                <div class="student-assignment-modal__actions">
                                    <a href="{{ route('student.assignment.submit', $assignment->assignment_id) }}" class="cdetail-btn cdetail-btn--primary cdetail-btn--sm">
                                        <i class="fas fa-pen-to-square" aria-hidden="true"></i> Edit
                                    </a>
                                    <form action="{{ route('student.assignment.destroy', $assignment->assignment_id) }}" method="POST" onsubmit="return confirm('Remove your submission? This cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="student-assignment-modal__remove">
                                            <i class="fas fa-trash" aria-hidden="true"></i> Remove
                                        </button>
                                    </form>
                                </div>
                            @endif
                        @else
                            <div class="student-assignment-modal__empty">
                                <p>No submission yet. Start recording your recitation to submit this assignment.</p>
                                <a href="{{ route('student.assignment.submit', $assignment->assignment_id) }}" class="cdetail-btn cdetail-btn--primary cdetail-btn--sm">
                                    <i class="fas fa-microphone" aria-hidden="true"></i> Start Recording
                                </a>
                            </div>
                        @endif
                    </section>
                </div>
            </section>
        </div>
    @endforeach

    <script>
    (function () {
        var body = document.body;
        var lastFocused = null;

        function closeModal(modal) {
            if (!modal) return;
            modal.classList.remove('is-open');
            modal.hidden = true;
            if (!document.querySelector('.student-assignment-modal.is-open')) {
                body.classList.remove('student-assignment-modal-open');
                if (lastFocused && typeof lastFocused.focus === 'function') lastFocused.focus();
                lastFocused = null;
            }
        }

        function openModal(modal) {
            if (!modal) return;
            lastFocused = document.activeElement;
            modal.hidden = false;
            modal.classList.add('is-open');
            body.classList.add('student-assignment-modal-open');
            var closeButton = modal.querySelector('.student-assignment-modal__close');
            if (closeButton) closeButton.focus();
        }

        document.querySelectorAll('[data-open-assignment-modal]').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                openModal(document.getElementById(trigger.getAttribute('data-open-assignment-modal')));
            });
        });

        document.querySelectorAll('.student-assignment-modal [data-close-assignment-modal]').forEach(function (closer) {
            closer.addEventListener('click', function () {
                closeModal(closer.closest('.student-assignment-modal'));
            });
        });

        document.addEventListener('keydown', function (event) {
            var open = document.querySelector('.student-assignment-modal.is-open');
            if (!open) return;

            if (event.key === 'Escape') {
                event.preventDefault();
                closeModal(open);
                return;
            }

            if (event.key === 'Tab') {
                var focusable = Array.prototype.slice.call(open.querySelectorAll(
                    'a[href], button:not([disabled]), audio[controls], iframe, [tabindex]:not([tabindex="-1"])'
                )).filter(function (element) { return element.offsetParent !== null; });
                if (!focusable.length) return;
                var first = focusable[0];
                var last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
            }
        });
    })();
    </script>
@endif
@endsection
