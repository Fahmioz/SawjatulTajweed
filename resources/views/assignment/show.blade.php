@extends(auth()->user()->role_id == 2 ? 'layouts.student' : 'layouts.teacher')

@section('title', 'Assignment Details')
@section('user-role', (auth()->user()->role_id == 3 ? 'Teacher' : 'Student') . ' • Assignment Details')

@section('navigation')
    @if(auth()->user()->role_id == 3)
        @include('partials.teacher-nav')
    @else
        @include('partials.student-nav')
    @endif
@endsection

@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/assignment-show.css') }}?v=5">
@endsection

@section('content')
@php
    $isTeacher = auth()->user()->role_id == 3;
    $isStudent = auth()->user()->role_id == 2;
    $endVerse = $assignment->end_verse ?? $assignment->start_verse;
    $expectedRecitation = (string) ($assignment->expected_recitation ?? '');
    $hasTajweedMarkup = str_contains($expectedRecitation, '<tajweed') || str_contains($expectedRecitation, '<span class=end');
    $referenceAudio = (string) ($assignment->reference_audio_url ?? '');
    $referenceSrc = str_starts_with($referenceAudio, 'references/')
        ? Storage::url($referenceAudio)
        : $referenceAudio;
    $isGraded = $submission && ($submission->status ?? '') === 'graded';
    $editingClosed = !empty($assignment->due_date) && now()->greaterThan($assignment->due_date);

    $analysis = $submission ? $submission->tajweed_analysis : null;
    $report = ($analysis['source'] ?? null) === 'quranlab-web-sdk'
        ? ($analysis['report'] ?? [])
        : [];
    $engine = $report['result'] ?? [];
    $findings = [];

    foreach (($engine['sites'] ?? []) as $site) {
        foreach (($site['flagged']['strict']['classes'] ?? []) as $category) {
            $findings[] = 'Possible phonetic difference at unit ' . ((int) ($site['i'] ?? -1) + 1) . ': ' . str_replace('_', ' ', (string) $category) . '.';
        }
    }
    foreach (($engine['madd']['items'] ?? []) as $item) {
        if (!empty($item['flagged']['strict']) || ($item['verdict'] ?? '') === 'weak') {
            $acoustic = $item['acoustic'] ?? [];
            $reason = $item['verdict_reason'] ?? '';
            $requiredSeconds = $acoustic['required_min_s'] ?? null;
            if ($requiredSeconds === null) {
                $requiredCounts = $acoustic['required_counts'] ?? null;
                $requiredSeconds = $requiredCounts >= 6 ? 1.8 : ($requiredCounts >= 4 ? 1.0 : 0.45);
            }
            $maxSeconds = $acoustic['required_max_s'] ?? ((($acoustic['required_counts'] ?? 2) >= 4) ? 2.5 : 1.25);
            $hold = '';
            if ($reason === 'missed') {
                $hold = (isset($acoustic['held_s']) && ($acoustic['available'] ?? true) !== false) ? ' (held ' . number_format((float) $acoustic['held_s'], 2) . 's, needs at least ' . number_format((float) $requiredSeconds, 2) . 's)' : ' (no hold of at least ' . number_format((float) $requiredSeconds, 2) . 's detected)';
            } elseif ($reason === 'too_long' && (isset($acoustic['held_s']) && ($acoustic['available'] ?? true) !== false) && $maxSeconds !== null) {
                $hold = ' (held ' . number_format((float) $acoustic['held_s'], 2) . 's, max ' . number_format((float) $maxSeconds, 2) . 's)';
            } elseif ((isset($acoustic['held_s']) && ($acoustic['available'] ?? true) !== false)) {
                $hold = ' (held ' . number_format((float) $acoustic['held_s'], 2) . 's, needs at least ' . number_format((float) $requiredSeconds, 2) . 's)';
            }
            $prefix = $reason === 'too_long'
                ? 'Madd held too long at unit '
                : ($reason === 'missed' ? 'Madd missed at unit ' : 'Madd too short at unit ');
            $suffix = $reason === 'too_long'
                ? ' — shorten it to the required count.'
                : ($reason === 'missed' ? '.' : ' — hold the vowel slightly longer.');
            $findings[] = $prefix . ((int) ($item['i'] ?? -1) + 1) . $hold . $suffix;
        }
    }
    foreach (($engine['ghunnah'] ?? []) as $item) {
        if (!empty($item['flagged']['strict']) || ($item['verdict'] ?? '') === 'weak') {
            $acoustic = $item['acoustic'] ?? [];
            $reason = $item['verdict_reason'] ?? '';
            $ruleName = $item['rule'] ?? 'Ghunnah';
            $hold = '';
            if ($reason === 'missed') {
                $hold = (isset($acoustic['held_s']) && ($acoustic['available'] ?? true) !== false) ? ' (held ' . number_format((float) $acoustic['held_s'], 2) . 's, needs at least 0.45s)' : ' (no hold of at least 0.45s detected)';
            } elseif ($reason === 'too_long' && (isset($acoustic['held_s']) && ($acoustic['available'] ?? true) !== false)) {
                $hold = ' (held ' . number_format((float) $acoustic['held_s'], 2) . 's, max ' . number_format((float) ($acoustic['required_max_s'] ?? 1.35), 2) . 's)';
            } elseif ((isset($acoustic['held_s']) && ($acoustic['available'] ?? true) !== false)) {
                $hold = ' (held ' . number_format((float) $acoustic['held_s'], 2) . 's, needs at least 0.45s)';
            }
            $prefix = $reason === 'too_long'
                ? $ruleName . ' held too long at unit '
                : ($reason === 'missed' ? $ruleName . ' missed at unit ' : $ruleName . ' too short at unit ');
            $suffix = $reason === 'too_long'
                ? ' — shorten the nasal hold.'
                : ($reason === 'missed' ? '.' : ' — hold the nasal sound for 2 harakah.');
            $findings[] = $prefix . ((int) ($item['i'] ?? -1) + 1) . $hold . $suffix;
        }
    }
    foreach (($engine['qalqalah'] ?? []) as $item) {
        if (!empty($item['flagged']['strict']) || ($item['verdict'] ?? '') === 'weak') {
            $findings[] = 'Weak or missing Qalqalah bounce detected at unit ' . ((int) ($item['i'] ?? -1) + 1) . '.';
        }
    }
    foreach (($engine['gemination'] ?? []) as $item) {
        if (!empty($item['flagged']['strict'])) {
            $findings[] = 'Possible gemination signal at unit ' . ((int) ($item['i'] ?? -1) + 1) . '.';
        }
    }
    foreach (($engine['words'] ?? []) as $item) {
        if (!empty($item['flagged']['strict'])) {
            $findings[] = 'Possible broader pronunciation difference in word ' . ((int) ($item['i'] ?? -1) + 1) . '.';
        }
    }
@endphp

<div class="ad-shell">
    <header class="ad-header">
        <div class="ad-header__copy">
            <div class="ad-breadcrumb">
                <span>Assignments</span>
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
                <span>Details</span>
            </div>
            <span class="ad-eyebrow"><i class="fas fa-book-quran" aria-hidden="true"></i> Quran recitation workspace</span>
            <h1>Assignment Details</h1>
            <p class="ad-subtitle">
                {{ $assignment->surah }}
                <span aria-hidden="true">·</span>
                Verses {{ $assignment->start_verse }}–{{ $endVerse }}
            </p>
        </div>

        <div class="ad-header__side">
            @if($isStudent)
                @if($submission)
                    @if($isGraded)
                        <span class="ad-status ad-status--complete">
                            <i class="fas fa-check-circle" aria-hidden="true"></i> Graded
                        </span>
                    @else
                        <span class="ad-status ad-status--pending">
                            <i class="fas fa-hourglass-half" aria-hidden="true"></i> Pending review
                        </span>
                    @endif
                @else
                    <span class="ad-status ad-status--muted">
                        <i class="fas fa-clock" aria-hidden="true"></i> Not submitted
                    </span>
                @endif
            @else
                @if($notSubmittedStudents->isEmpty())
                    <span class="ad-status ad-status--complete">
                        <i class="fas fa-check-double" aria-hidden="true"></i> All submitted
                    </span>
                @else
                    <span class="ad-status ad-status--pending">
                        <i class="fas fa-tasks" aria-hidden="true"></i> In progress
                    </span>
                @endif
            @endif

            <div class="ad-actions">
                <a href="{{ route('classroom.show', $classroom->id) }}" class="ad-btn ad-btn--ghost">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Back
                </a>

                @if($isTeacher)
                    <a href="{{ route('assignment.edit', $assignment->assignment_id) }}" class="ad-btn ad-btn--soft">
                        <i class="fas fa-edit" aria-hidden="true"></i> Edit
                    </a>
                    <form action="{{ route('assignment.destroy', $assignment->assignment_id) }}" method="POST" class="ad-inline-form" onsubmit="return confirm('Are you sure you want to delete this assignment?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="ad-btn ad-btn--danger">
                            <i class="fas fa-trash" aria-hidden="true"></i> Delete
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </header>

    <div class="ad-grid">
        <main class="ad-main">
            <section class="ad-card" aria-labelledby="ad-recitation-heading">
                <div class="ad-card__head">
                    <div>
                        <span class="ad-kicker">Recitation brief</span>
                        <h2 id="ad-recitation-heading">Assigned Quran verse</h2>
                    </div>
                    <span class="ad-card__mark" aria-hidden="true">01</span>
                </div>

                <div class="ad-card__body">
                    <div class="ad-meta-row">
                        <div class="ad-meta-item">
                            <span class="ad-meta-label"><i class="fas fa-mosque" aria-hidden="true"></i> Surah</span>
                            <span class="ad-meta-value">{{ $assignment->surah }}</span>
                        </div>
                        <div class="ad-meta-item">
                            <span class="ad-meta-label"><i class="fas fa-list-ol" aria-hidden="true"></i> Ayat from</span>
                            <span class="ad-meta-value">{{ $assignment->start_verse }}</span>
                        </div>
                        <div class="ad-meta-item">
                            <span class="ad-meta-label"><i class="fas fa-list-ol" aria-hidden="true"></i> Ayat to</span>
                            <span class="ad-meta-value">{{ $assignment->end_verse ?? 'N/A' }}</span>
                        </div>
                    </div>

                    @if($assignment->instructions)
                        <div class="ad-row">
                            <div class="ad-row__title"><i class="fas fa-clipboard-list" aria-hidden="true"></i> Instructions</div>
                            <p class="ad-row__text">{{ $assignment->instructions }}</p>
                        </div>
                    @endif

                    @if($assignment->tajweed_rules && count($assignment->tajweed_rules) > 0)
                        <div class="ad-row">
                            <div class="ad-row__title"><i class="fas fa-star" aria-hidden="true"></i> Tajweed focus</div>
                            <div class="ad-badges">
                                @foreach($assignment->tajweed_rules as $rule)
                                    <span class="ad-badge">{{ $rule }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($expectedRecitation !== '')
                        <div class="ad-row ad-row--verse">
                            <div class="ad-row__title"><i class="fas fa-language" aria-hidden="true"></i> Expected Arabic text</div>
                            <div class="ad-verse-panel" dir="rtl" lang="ar">
                                @if($hasTajweedMarkup)
                                    {!! $expectedRecitation !!}
                                @else
                                    {!! nl2br(e($expectedRecitation)) !!}
                                @endif
                            </div>
                        </div>
                    @endif

                    @if($referenceAudio !== '')
                        <div class="ad-row">
                            <div class="ad-row__title"><i class="fas fa-headphones" aria-hidden="true"></i> Reference audio · Sheikh Alafasy</div>
                            <div class="ad-audio">
                                <div class="ad-audio__icon" aria-hidden="true"><i class="fas fa-volume-up"></i></div>
                                <div class="ad-audio__main">
                                    @if($assignment->start_verse != $assignment->end_verse)
                                        <p class="ad-audio__note">Verses {{ $assignment->start_verse }}–{{ $assignment->end_verse }} · continuous recitation</p>
                                    @endif

                                    @if(!$isTeacher)
                                        <div class="ad-audio__protected" oncontextmenu="return false;">
                                            <audio
                                                controls
                                                preload="metadata"
                                                controlsList="nodownload noremoteplayback"
                                                oncontextmenu="return false;"
                                                aria-label="Reference recitation audio">
                                                <source src="{{ $referenceSrc }}" type="audio/mpeg">
                                                Your browser does not support the audio element.
                                            </audio>
                                        </div>
                                        <p class="ad-audio__note"><i class="fas fa-info-circle" aria-hidden="true"></i> Audio download is restricted for students.</p>
                                    @else
                                        <audio controls preload="metadata" aria-label="Reference recitation audio">
                                            <source src="{{ $referenceSrc }}" type="audio/mpeg">
                                            Your browser does not support the audio element.
                                        </audio>
                                    @endif

                                    <p class="ad-audio__hint">Listen to the correct pronunciation before recording your recitation.</p>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            @if($assignment->material)
                <section class="ad-card" aria-labelledby="ad-resources-heading">
                    <div class="ad-card__head">
                        <div>
                            <span class="ad-kicker">Supporting resources</span>
                            <h2 id="ad-resources-heading">Reference materials</h2>
                        </div>
                        <span class="ad-card__mark" aria-hidden="true">02</span>
                    </div>
                    <div class="ad-card__body">
                        <p class="ad-resource-title">{{ $assignment->material->title }}</p>

                        @if($assignment->material->items && $assignment->material->items->count() > 0)
                            <div class="ad-resource-list">
                                @foreach($assignment->material->items as $item)
                                    @if($item->type === 'youtube' && $item->path)
                                        @php
                                            preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $item->path, $ytMatch);
                                            $videoId = $ytMatch[1] ?? null;
                                        @endphp
                                        @if($videoId)
                                            <div class="ad-video">
                                                @if($item->title)
                                                    <div class="ad-video__title"><i class="fab fa-youtube" aria-hidden="true"></i> {{ $item->title }}</div>
                                                @endif
                                                <iframe
                                                    width="100%"
                                                    height="210"
                                                    src="https://www.youtube.com/embed/{{ $videoId }}"
                                                    title="{{ $item->title ?: 'Reference video' }}"
                                                    frameborder="0"
                                                    loading="lazy"
                                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                                    allowfullscreen></iframe>
                                            </div>
                                        @endif
                                    @elseif(in_array($item->type, ['file','image']) && $item->path)
                                        <a href="{{ asset('storage/' . $item->path) }}" target="_blank" rel="noopener" class="ad-resource-link">
                                            <i class="fas fa-file-pdf" aria-hidden="true"></i>
                                            <span>{{ $item->title ?: basename($item->path) }}</span>
                                            <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                        </a>
                                    @elseif($item->type === 'url' && $item->path)
                                        <a href="{{ $item->path }}" target="_blank" rel="noopener" class="ad-resource-link">
                                            <i class="fas fa-link" aria-hidden="true"></i>
                                            <span>{{ $item->title ?: $item->path }}</span>
                                            <i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <p class="ad-empty-note">No items attached to this material.</p>
                        @endif

                        <a href="{{ route('student.material.show', ['id' => $assignment->material->material_id, 'from' => 'assignment', 'assignment' => $assignment->assignment_id]) }}" class="ad-link-action">
                            <i class="fas fa-book-open" aria-hidden="true"></i>
                            View full material
                            <i class="fas fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </section>
            @endif
        </main>

        <aside class="ad-side">
            <section class="ad-card" aria-labelledby="ad-overview-heading">
                <div class="ad-card__head">
                    <div>
                        <span class="ad-kicker">At a glance</span>
                        <h2 id="ad-overview-heading">Assignment overview</h2>
                    </div>
                </div>
                <div class="ad-card__body">
                    <div class="ad-detail-list">
                        <div class="ad-detail">
                            <span class="ad-detail__label"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Due date</span>
                            <span class="ad-detail__value">{{ $assignment->due_date->format('F d, Y h:i A') }}</span>
                        </div>
                        <div class="ad-detail">
                            <span class="ad-detail__label"><i class="fas fa-star" aria-hidden="true"></i> Total marks</span>
                            <span class="ad-detail__value">{{ $assignment->total_marks }} points</span>
                        </div>
                        <div class="ad-detail">
                            <span class="ad-detail__label"><i class="fas fa-microphone" aria-hidden="true"></i> Submission type</span>
                            <span class="ad-detail__value">
                                <span class="ad-mini-badge">
                                    @if($assignment->is_voice_submission)
                                        <i class="fas fa-microphone" aria-hidden="true"></i> Voice recording
                                    @else
                                        <i class="fas fa-keyboard" aria-hidden="true"></i> Text submission
                                    @endif
                                </span>
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="ad-card" aria-labelledby="ad-submission-heading">
                <div class="ad-card__head">
                    <div>
                        <span class="ad-kicker">Progress</span>
                        <h2 id="ad-submission-heading">
                            @if($isTeacher)
                                Submission overview
                            @else
                                Your submission
                            @endif
                        </h2>
                    </div>
                </div>

                <div class="ad-card__body">
                    @if($isTeacher)
                        <div class="ad-split">
                            <section class="ad-split__panel">
                                <h3><i class="fas fa-check-circle" aria-hidden="true"></i> Submitted <span>{{ $submissions->count() }}</span></h3>
                                @if($submissions->isEmpty())
                                    <p class="ad-empty-note">No submissions yet.</p>
                                @else
                                    <ul class="ad-list">
                                        @foreach($submissions as $submission)
                                            <li>
                                                <span>{{ $submission->student->name ?? 'Unknown' }}</span>
                                                @if($submission->score)
                                                    <span class="ad-mini-badge">{{ $submission->score->score }}/{{ $assignment->total_marks }}</span>
                                                @else
                                                    <span class="ad-muted">Not graded</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </section>

                            <section class="ad-split__panel">
                                <h3><i class="fas fa-exclamation-circle" aria-hidden="true"></i> Due <span>{{ $notSubmittedStudents->count() }}</span></h3>
                                @if($notSubmittedStudents->isEmpty())
                                    <p class="ad-empty-note">All students submitted.</p>
                                @else
                                    <ul class="ad-list">
                                        @foreach($notSubmittedStudents as $student)
                                            <li>
                                                <span>{{ $student->name ?? 'Unknown' }}</span>
                                                <span class="ad-mini-badge ad-mini-badge--muted">Pending</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </section>
                        </div>
                    @elseif($submission)
                        <div class="ad-detail-list ad-detail-list--submission">
                            <div class="ad-detail">
                                <span class="ad-detail__label"><i class="fas fa-clock" aria-hidden="true"></i> Submitted at</span>
                                <span class="ad-detail__value">{{ $submission->submitted_at ? $submission->submitted_at->format('F d, Y h:i A') : 'Processing…' }}</span>
                            </div>
                            <div class="ad-detail">
                                <span class="ad-detail__label"><i class="fas fa-list-check" aria-hidden="true"></i> Status</span>
                                <span class="ad-detail__value">
                                    <span class="ad-mini-badge {{ $isGraded ? 'ad-mini-badge--good' : 'ad-mini-badge--muted' }}">{{ $isGraded ? 'Graded' : 'Pending review' }}</span>
                                </span>
                            </div>
                            @if($isGraded && $submission->score)
                                <div class="ad-detail">
                                    <span class="ad-detail__label"><i class="fas fa-star" aria-hidden="true"></i> Teacher score</span>
                                    <span class="ad-detail__value ad-detail__value--score">{{ $submission->score->score ?? 'Not graded' }} / {{ $assignment->total_marks }}</span>
                                </div>
                            @endif
                        </div>

                        @if(!$isGraded)
                            <div class="ad-callout">
                                <i class="fas fa-hourglass-half" aria-hidden="true"></i>
                                <div>
                                    <strong>Waiting for your teacher</strong>
                                    <p>Your recitation has been submitted. Your teacher has not marked it yet, so no grade or teacher feedback is shown. The AI check below is only a practice aid.</p>
                                </div>
                            </div>
                        @endif

                        @if($submission->audio_file_path)
                            <div class="ad-audio ad-audio--submission">
                                <div class="ad-audio__icon" aria-hidden="true"><i class="fas fa-microphone"></i></div>
                                <div class="ad-audio__main">
                                    <span class="ad-row__title">Your recording</span>
                                    <audio controls preload="metadata" aria-label="Your submitted recording">
                                        <source src="{{ Storage::url($submission->audio_file_path) }}">
                                        Your browser does not support the audio element.
                                    </audio>
                                </div>
                            </div>
                        @endif

                        @if($report)
                            <section class="ad-check" aria-label="Quran Lab practice check">
                                <h3><i class="fas fa-wave-square" aria-hidden="true"></i> Quran Lab TajweedFormer V4</h3>
                                @if(!empty($report['heard_text']))
                                    <div class="ad-check__heard" dir="rtl" lang="ar">{{ $report['heard_text'] }}</div>
                                @endif
                                @if(($report['status'] ?? '') === 'judged')
                                    @if($findings)
                                        <ul class="ad-findings">
                                            @foreach($findings as $finding)
                                                <li>{{ $finding }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <p class="ad-muted">No supported signal crossed the current thresholds. This does not prove the recitation is correct.</p>
                                    @endif
                                    <p class="ad-muted"><i class="fas fa-circle-info" aria-hidden="true"></i> These preliminary signals are unverified by the model calibration. They are not a score or teacher grade.</p>
                                @else
                                    <p class="ad-muted">{{ $report['reason'] ?? 'No calibrated judgment was available for this recording.' }}</p>
                                @endif
                            </section>
                        @endif

                        @if($isGraded && $submission->score && !empty($submission->score->feedback))
                            <section class="ad-feedback" aria-label="Teacher feedback">
                                <span class="ad-row__title"><i class="fas fa-comment-dots" aria-hidden="true"></i> Teacher feedback</span>
                                <p>{{ $submission->score->feedback }}</p>
                            </section>
                        @endif

                        @if($editingClosed)
                            <p class="ad-locked"><i class="fas fa-lock" aria-hidden="true"></i> The due date has passed, so this submission can no longer be edited or removed.</p>
                        @else
                            <div class="ad-actions ad-actions--submission">
                                <a href="{{ route('student.assignment.submit', $assignment->assignment_id) }}" class="ad-btn ad-btn--soft">
                                    <i class="fas fa-pen-to-square" aria-hidden="true"></i> Edit
                                </a>
                                <form action="{{ route('student.assignment.destroy', $assignment->assignment_id) }}" method="POST" class="ad-inline-form" onsubmit="return confirm('Remove your submission? This cannot be undone.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="ad-btn ad-btn--danger">
                                        <i class="fas fa-trash" aria-hidden="true"></i> Remove
                                    </button>
                                </form>
                            </div>
                        @endif
                    @else
                        <div class="ad-empty-state">
                            <span class="ad-empty-state__icon"><i class="fas fa-microphone-lines" aria-hidden="true"></i></span>
                            <h3>No submission yet</h3>
                            <p>{{ $isStudent ? 'Start recording your recitation to submit this assignment.' : 'Waiting for student submission.' }}</p>
                            @if($isStudent)
                                <a href="{{ route('student.assignment.submit', $assignment->assignment_id) }}" class="ad-btn ad-btn--primary">
                                    <i class="fas fa-microphone" aria-hidden="true"></i> Start recording
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </section>
        </aside>
    </div>
</div>
@endsection
