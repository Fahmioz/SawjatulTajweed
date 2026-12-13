@extends('layouts.teacher')

@section('title', 'Grade Submission')
@section('user-role', 'Teacher • Grade Submission')

@section('navigation')
    @include('partials.teacher-nav')
@endsection

@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/grade-submission.css') }}?v=3">
@endsection

@section('content')
@php
    $storedAnalysis = $submission->tajweed_analysis;
    if (is_string($storedAnalysis)) {
        $storedAnalysis = json_decode($storedAnalysis, true) ?: [];
    }

    $quranLabReport = is_array($storedAnalysis) && ($storedAnalysis['source'] ?? null) === 'quranlab-web-sdk'
        ? ($storedAnalysis['report'] ?? [])
        : [];
    $quranLabEngine = $quranLabReport['result'] ?? [];
    $quranLabFindings = [];

    // Resolve findings to the actual Arabic word (via the report's word
    // indexes) instead of opaque unit numbers.
    $expectedTextForWords = (string) (($expectedRecitationDisplay ?? '') ?: ($quranLabReport['expected_text'] ?? '') ?: ($submission->assignment->expected_recitation ?? ''));
    $expectedWords = preg_split('/\s+/u', trim(preg_replace('/[﴿﴾۝]/u', ' ', strip_tags($expectedTextForWords))), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    // Drop ayah-number tokens (e.g. the ١ from <span class=end>١</span>) so
    // word indexes stay aligned with the report's path_word indexes.
    $expectedWords = array_values(array_filter($expectedWords, function ($word) {
        return !preg_match('/^[\x{0660}-\x{0669}0-9]+$/u', $word);
    }));
    $wordAtUnit = function ($unit) use ($quranLabEngine, $expectedWords) {
        $unit = (int) $unit;
        $wordIndex = $quranLabEngine['path_word'][$unit] ?? null;
        return (is_int($wordIndex) && isset($expectedWords[$wordIndex]))
            ? $expectedWords[$wordIndex]
            : 'unit ' . ($unit + 1);
    };

    foreach (($quranLabEngine['sites'] ?? []) as $site) {
        foreach (($site['flagged']['strict']['classes'] ?? []) as $category) {
            $quranLabFindings[] = 'Possible phonetic difference in ' . $wordAtUnit($site['i'] ?? -1) . ': ' . str_replace('_', ' ', (string) $category) . '.';
        }
    }
    foreach (($quranLabEngine['madd']['items'] ?? []) as $item) {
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
                ? 'Madd held too long in '
                : ($reason === 'missed' ? 'Madd missed in ' : 'Madd too short in ');
            $suffix = $reason === 'too_long'
                ? ' — shorten it to the required count.'
                : ($reason === 'missed' ? '.' : ' — hold the vowel slightly longer.');
            $quranLabFindings[] = $prefix . $wordAtUnit($item['i'] ?? -1) . $hold . $suffix;
        }
    }
    foreach (($quranLabEngine['ghunnah'] ?? []) as $item) {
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
                ? $ruleName . ' held too long in '
                : ($reason === 'missed' ? $ruleName . ' missed in ' : $ruleName . ' too short in ');
            $suffix = $reason === 'too_long'
                ? ' — shorten the nasal hold.'
                : ($reason === 'missed' ? '.' : ' — hold the nasal sound for 2 harakah.');
            $quranLabFindings[] = $prefix . $wordAtUnit($item['i'] ?? -1) . $hold . $suffix;
        }
    }
    foreach (($quranLabEngine['qalqalah'] ?? []) as $item) {
        if (!empty($item['flagged']['strict']) || ($item['verdict'] ?? '') === 'weak') {
            $quranLabFindings[] = 'Weak or missing Qalqalah bounce detected in ' . $wordAtUnit($item['i'] ?? -1) . '.';
        }
    }
    foreach (($quranLabEngine['gemination'] ?? []) as $item) {
        if (!empty($item['flagged']['strict'])) {
            $quranLabFindings[] = 'Possible gemination signal in ' . $wordAtUnit($item['i'] ?? -1) . '.';
        }
    }
    foreach (($quranLabEngine['words'] ?? []) as $item) {
        if (!empty($item['flagged']['strict'])) {
            $wordIndex = (int) ($item['i'] ?? -1);
            $quranLabFindings[] = 'Possible broader pronunciation difference in ' . ($expectedWords[$wordIndex] ?? ('word ' . ($wordIndex + 1))) . '.';
        }
    }

    $recitedTextDisplay = (string) ($quranLabReport['heard_text'] ?? '');
    $pauseMarkerCount = (int) ($storedAnalysis['pause_markers']['count'] ?? 0);
    $expectedRecitation = (string) ($expectedRecitationDisplay ?: ($submission->assignment->expected_recitation ?? ''));
    $hasTajweedMarkup = str_contains($expectedRecitation, '<tajweed') || str_contains($expectedRecitation, '<span class=end');
    $isLate = $submission->created_at->gt($submission->assignment->due_date);
    $totalMarks = (int) ($submission->assignment->total_marks ?? 0);
    $previousScore = $submission->score->score ?? null;
    $previousPercent = ($previousScore !== null && $totalMarks > 0)
        ? round(($previousScore / $totalMarks) * 100, 1)
        : null;
    $defaultScore = old('score', $previousScore ?? '');
    $defaultFeedback = old('feedback', $submission->score->feedback ?? '');

    $audioUrl = null;
    $audioExists = false;
    $audioName = null;
    if ($submission->audio_file_path) {
        $audioUrl = \Storage::url($submission->audio_file_path);
        $audioExists = \Storage::disk('public')->exists($submission->audio_file_path);
        $audioName = basename($submission->audio_file_path);
    }

    // Group heard tokens into balanced word clusters so no single orphan fragment wraps alone.
    $textLength = function ($value) {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    };
    $heardWords = preg_split('/\s+/u', trim($recitedTextDisplay), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $heardGroups = [];
    $currentGroup = [];
    foreach ($heardWords as $word) {
        $candidate = implode(' ', array_merge($currentGroup, [$word]));
        if ($currentGroup && (count($currentGroup) >= 3 || $textLength($candidate) > 18)) {
            $heardGroups[] = $currentGroup;
            $currentGroup = [$word];
        } else {
            $currentGroup[] = $word;
        }
    }
    if ($currentGroup) {
        if ($heardGroups && $textLength(implode('', $currentGroup)) <= 3) {
            $last = count($heardGroups) - 1;
            $heardGroups[$last] = array_merge($heardGroups[$last], $currentGroup);
        } else {
            $heardGroups[] = $currentGroup;
        }
    }
@endphp

<div class="gr-studio">
    <header class="gr-top">
        <nav class="gr-crumb" aria-label="Breadcrumb">
            <span>Submissions</span>
            <i class="fas fa-chevron-right" aria-hidden="true"></i>
            <span>Grade recitation</span>
        </nav>
        <div class="gr-top__row">
            <div>
                <p class="gr-overline">Teacher review studio</p>
                <h1>Grade recitation</h1>
                <p class="gr-subtitle">
                    <strong>{{ $submission->student->name ?? 'Student' }}</strong>
                    <span aria-hidden="true">·</span>
                    {{ $submission->assignment->surah ?: ($submission->assignment->material->title ?? 'Assignment') }}
                </p>
            </div>
            <div class="gr-top__side">
                <span class="gr-punctuality {{ $isLate ? 'is-late' : 'is-ontime' }}">
                    {{ $isLate ? 'Past due' : 'On time' }}
                </span>
                <a href="{{ route('teacher.student.submissions', ['classroom' => $submission->assignment->class_id, 'student' => $submission->student_id]) }}" class="gr-back">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i>
                    Back to Submissions
                </a>
            </div>
        </div>
        <div class="gr-steps" aria-label="Review stages">
            <span class="is-current">01 Source</span>
            <span>02 Heard</span>
            <span>03 Audio</span>
            <span>04 Signals</span>
            <span>05 Decision</span>
            <span>06 Validation</span>
        </div>
    </header>

    <div class="gr-layout">
        <aside class="gr-context">
            <p class="gr-overline">Case file</p>
            <h2>{{ $submission->student->name ?? 'Unknown' }}</h2>
            <p class="gr-context__email">{{ $submission->student->email ?? '' }}</p>

            <dl class="gr-facts">
                <div>
                    <dt>Assignment</dt>
                    <dd>
                        @if($submission->assignment->surah)
                            {{ $submission->assignment->surah }}
                            · {{ $submission->assignment->start_verse }}@if($submission->assignment->end_verse)–{{ $submission->assignment->end_verse }}@endif
                        @else
                            {{ $submission->assignment->material ? $submission->assignment->material->title : 'Assignment' }}
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>Submitted</dt>
                    <dd>{{ $submission->created_at->format('M d, Y h:i A') }}</dd>
                </div>
                <div>
                    <dt>Due</dt>
                    <dd>{{ $submission->assignment->due_date->format('M d, Y h:i A') }}</dd>
                </div>
                <div>
                    <dt>Marks</dt>
                    <dd>{{ $totalMarks }} points</dd>
                </div>
                <div>
                    <dt>Status</dt>
                    <dd>{{ $submission->status === 'graded' ? 'Graded' : 'Pending review' }}</dd>
                </div>
            </dl>

            @if($previousScore !== null)
                <p class="gr-previous">Previously graded <strong>{{ $previousScore }}/{{ $totalMarks }}</strong></p>
            @endif
            <p class="gr-context__note">Practice signals are advisory and never determine the teacher grade.</p>
        </aside>

        <main class="gr-review">
            <section class="gr-stage">
                <div class="gr-stage__head">
                    <span class="gr-num">01</span>
                    <div>
                        <p class="gr-overline">Source text</p>
                        <h2>Expected recitation</h2>
                    </div>
                </div>
                @if($expectedRecitation !== '')
                    <div class="gr-quran" dir="rtl" lang="ar">
                        @if($hasTajweedMarkup)
                            {!! $expectedRecitation !!}
                        @else
                            {!! nl2br(e($expectedRecitation)) !!}
                        @endif
                    </div>
                    @if($submission->assignment->instructions)
                        <p class="gr-instruction">{{ $submission->assignment->instructions }}</p>
                    @endif
                @else
                    <p class="gr-empty">No expected recitation is stored for this assignment.</p>
                @endif
            </section>

            <section class="gr-stage">
                <div class="gr-stage__head">
                    <span class="gr-num">02</span>
                    <div>
                        <p class="gr-overline">Recognition</p>
                        <h2>What Quran Lab heard</h2>
                    </div>
                </div>
                @if($heardGroups)
                    <div class="gr-tokens" dir="rtl" lang="ar">
                        @foreach($heardGroups as $group)
                            <span class="gr-token">{{ implode(' ', $group) }}</span>
                        @endforeach
                    </div>
                    @if($pauseMarkerCount > 0)
                        <p class="gr-note">The ۝ symbol marks a long pause and does not reduce word accuracy.</p>
                    @endif
                @else
                    <p class="gr-empty">Recited text is not available yet for this submission.</p>
                @endif
            </section>

            @if($submission->audio_file_path)
                <section class="gr-stage">
                    <div class="gr-stage__head">
                        <span class="gr-num">03</span>
                        <div>
                            <p class="gr-overline">Audio</p>
                            <h2>Voice recording</h2>
                        </div>
                    </div>
                    @if($audioExists)
                        <audio id="grAudio" controls preload="metadata" controlsList="nodownload" class="gr-audio" src="{{ $audioUrl }}">
                            Your browser does not support the audio element.
                        </audio>
                        <div class="gr-audio-row">
                            <span class="gr-file">{{ $audioName }}</span>
                            <a href="{{ $audioUrl }}" download="{{ $audioName }}" class="gr-download">
                                Download audio
                                <i class="fas fa-arrow-down" aria-hidden="true"></i>
                            </a>
                        </div>
                    @else
                        <p class="gr-alert">Audio file not found: {{ $submission->audio_file_path }}</p>
                    @endif
                </section>
            @endif

            <section class="gr-stage">
                <div class="gr-stage__head">
                    <span class="gr-num">04</span>
                    <div>
                        <p class="gr-overline">Practice aid</p>
                        <h2>Quran Lab signals</h2>
                    </div>
                </div>
                @if($quranLabReport)
                    @if(($quranLabReport['status'] ?? '') === 'judged')
                        @if($quranLabFindings)
                            <ul class="gr-findings">
                                @foreach($quranLabFindings as $finding)
                                    <li>{{ $finding }}</li>
                                @endforeach
                            </ul>
                        @else
                            <p class="gr-note">No supported signal crossed the current thresholds. This does not prove the recitation is correct.</p>
                        @endif
                        <p class="gr-note">Preliminary signals from unverified model calibration. They are not a score, suggested grade, or teacher assessment.</p>
                    @else
                        <p class="gr-note">{{ $quranLabReport['reason'] ?? 'No calibrated judgment was available for this recording.' }}</p>
                    @endif
                @elseif($submission->tajweed_analysis)
                    <p class="gr-note">This submission contains a result from the retired analysis pipeline. Review the recording and grade it yourself.</p>
                @else
                    <p class="gr-empty">No practice signals are available for this submission.</p>
                @endif
            </section>

            <section class="gr-stage">
                <div class="gr-stage__head">
                    <span class="gr-num">05</span>
                    <div>
                        <p class="gr-overline">Decision</p>
                        <h2>{{ $submission->status === 'graded' ? 'Update grade' : 'Grade submission' }}</h2>
                    </div>
                </div>
                <form method="POST" action="{{ route('teacher.submission.update.grade', $submission->id) }}" class="gr-form">
                    @csrf
                    <div class="gr-form-grid">
                        <div class="gr-field">
                            <label for="grScore" class="gr-label">Points earned *</label>
                            <div class="gr-score-row">
                                <input
                                    id="grScore"
                                    type="number"
                                    name="score"
                                    min="0"
                                    max="{{ $totalMarks }}"
                                    step="0.5"
                                    value="{{ $defaultScore }}"
                                    required
                                    class="gr-input gr-input--score"
                                >
                                <span class="gr-out-of">/ {{ $totalMarks }}</span>
                            </div>
                            @error('score')
                                <p class="gr-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="gr-field gr-field--wide">
                            <label for="grFeedback" class="gr-label">Feedback *</label>
                            <textarea
                                id="grFeedback"
                                name="feedback"
                                required
                                rows="6"
                                class="gr-input gr-textarea"
                                placeholder="Write clear, actionable feedback for the student..."
                            >{{ $defaultFeedback }}</textarea>
                            @error('feedback')
                                <p class="gr-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                    <button type="submit" class="gr-action">
                        {{ $submission->status === 'graded' ? 'Update grade' : 'Submit grade' }}
                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>
            </section>

            <section class="gr-stage">
                <div class="gr-stage__head">
                    <span class="gr-num">06</span>
                    <div>
                        <p class="gr-overline">Audit</p>
                        <h2>Validate AI result</h2>
                    </div>
                </div>
                <p class="gr-note">Record whether the AI analysis matches your own review.</p>
                <form method="POST" action="{{ route('teacher.submission.ai-review', $submission->id) }}" class="gr-form">
                    @csrf
                    <div class="gr-form-grid gr-form-grid--validation">
                        <div class="gr-field">
                            <label for="grStatus" class="gr-label">Review status *</label>
                            <select id="grStatus" name="status" class="gr-input" required>
                                @foreach(['confirmed' => 'Confirmed', 'needs_review' => 'Needs review', 'disputed' => 'Disputed'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('status', $aiReview->status ?? '') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="gr-field gr-field--wide">
                            <label for="grValidationNote" class="gr-label">Validation note</label>
                            <textarea
                                id="grValidationNote"
                                name="feedback"
                                rows="4"
                                class="gr-input gr-textarea"
                                placeholder="Explain any correction or follow-up needed..."
                            >{{ old('feedback', $aiReview->feedback ?? '') }}</textarea>
                        </div>
                    </div>
                    <button type="submit" class="gr-action gr-action--quiet">
                        {{ $aiReview ? 'Update validation' : 'Save validation' }}
                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>
            </section>
        </main>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const audio = document.getElementById('grAudio');
        if (!audio) return;
        audio.addEventListener('error', function () {
            if (audio.dataset.grShown) return;
            audio.dataset.grShown = '1';
            const note = document.createElement('p');
            note.className = 'gr-alert';
            note.textContent = 'Audio playback failed in this browser. Download the file to listen offline.';
            audio.insertAdjacentElement('afterend', note);
        }, { once: true });
    });
</script>
@endsection
