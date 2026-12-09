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
    <link rel="stylesheet" href="{{ asset('css/assignment-show.css') }}?v=4">
@endsection

@section('content')
<div class="assignment-page">
    <!-- Page Header -->
    <header class="page-header">
        <div class="header-copy">
            <span class="eyebrow"><i class="fas fa-book-quran" aria-hidden="true"></i> Quran recitation</span>
            <h1>Assignment Details</h1>
            <p class="header-summary">
                {{ $assignment->surah }}
                · Verses {{ $assignment->start_verse }}–{{ $assignment->end_verse ?? $assignment->start_verse }}
            </p>
        </div>

        <div class="header-actions">
            @if(auth()->user()->role_id == 2)
                {{-- Student Status --}}
                @if($submission)
                    @if(($submission->status ?? '') === 'graded')
                        <span class="status-pill is-complete">
                            <i class="fas fa-check-circle" aria-hidden="true"></i> Graded
                        </span>
                    @else
                        <span class="status-pill is-pending">
                            <i class="fas fa-hourglass-half" aria-hidden="true"></i> Pending review
                        </span>
                    @endif
                @else
                    <span class="status-pill is-pending">
                        <i class="fas fa-clock" aria-hidden="true"></i> Pending
                    </span>
                @endif
            @else
                {{-- Teacher Status --}}
                @if($notSubmittedStudents->isEmpty())
                    <span class="status-pill is-complete">
                        <i class="fas fa-check-double" aria-hidden="true"></i> All Submitted
                    </span>
                @else
                    <span class="status-pill is-pending">
                        <i class="fas fa-tasks" aria-hidden="true"></i> In Progress
                    </span>
                @endif
            @endif

            <a href="{{ route('classroom.show', $classroom->id) }}" class="btn btn-back">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> Back
            </a>

            {{-- Teacher Actions --}}
            @if(auth()->user()->role_id == 3)
                <a href="{{ route('assignment.edit', $assignment->assignment_id) }}" class="btn btn-edit">
                    <i class="fas fa-edit" aria-hidden="true"></i> Edit
                </a>
                <form action="{{ route('assignment.destroy', $assignment->assignment_id) }}" method="POST" class="inline-form" onsubmit="return confirm('Are you sure you want to delete this assignment?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-delete">
                        <i class="fas fa-trash" aria-hidden="true"></i> Delete
                    </button>
                </form>
            @endif
        </div>
    </header>

    <!-- Two-column assignment dashboard -->
    <div class="assignment-layout">
        <!-- LEFT COLUMN: Assignment Details -->
        <main class="assignment-primary">
            <!-- Assigned Quran Verse -->
            <section class="detail-card" aria-labelledby="assigned-quran-heading">
                <div class="section-kicker">Recitation target</div>
                <h2 class="section-title" id="assigned-quran-heading">
                    <span class="section-icon"><i class="fas fa-book-quran" aria-hidden="true"></i></span>
                    Assigned Quran Verse
                </h2>

                <div class="detail-section gold">
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-mosque" aria-hidden="true"></i> Surah</div>
                            <div class="info-value">{{ $assignment->surah }}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-list-ol" aria-hidden="true"></i> Ayat From</div>
                            <div class="info-value">{{ $assignment->start_verse }}</div>
                        </div>
                        <div class="info-item">
                            <div class="info-label"><i class="fas fa-list-ol" aria-hidden="true"></i> Ayat To</div>
                            <div class="info-value">{{ $assignment->end_verse ?? 'N/A' }}</div>
                        </div>
                    </div>

                    @if($assignment->tajweed_rules && count($assignment->tajweed_rules) > 0)
                        <hr class="section-divider">
                        <div class="info-label"><i class="fas fa-star" aria-hidden="true"></i> Focus on Tajweed Rules:</div>
                        <div class="rules-container">
                            @foreach($assignment->tajweed_rules as $rule)
                                <span class="rule-badge">{{ $rule }}</span>
                            @endforeach
                        </div>
                    @endif

                    @if($assignment->expected_recitation)
                        @php
                            $expectedRecitation = $assignment->expected_recitation;
                            $hasTajweedMarkup = str_contains($expectedRecitation, '<tajweed') || str_contains($expectedRecitation, '<span class=end');
                        @endphp
                        <hr class="section-divider">
                        <div class="info-label"><i class="fas fa-language" aria-hidden="true"></i> Expected Arabic Text:</div>
                        <div class="quran-verse-display" dir="rtl" lang="ar">
                            @if($hasTajweedMarkup)
                                {!! $expectedRecitation !!}
                            @else
                                {!! nl2br(e($expectedRecitation)) !!}
                            @endif
                        </div>
                    @endif

                    @if($assignment->reference_audio_url)
                        <hr class="section-divider">
                        <div class="info-label"><i class="fas fa-headphones" aria-hidden="true"></i> Reference Audio (Sheikh Alafasy):</div>
                        <div class="audio-panel">
                            @if($assignment->start_verse != $assignment->end_verse)
                                <p class="audio-note">
                                    Verses {{ $assignment->start_verse }} - {{ $assignment->end_verse }} (Continuous Recitation)
                                </p>
                            @endif

                            @if(auth()->user()->role_id != 3)
                                {{-- Student view: Protected audio player --}}
                                <div class="audio-protected" oncontextmenu="return false;">
                                    <audio
                                        controls
                                        preload="metadata"
                                        controlsList="nodownload noremoteplayback"
                                        oncontextmenu="return false;"
                                        aria-label="Reference recitation audio">
                                        @if(str_starts_with($assignment->reference_audio_url, 'references/'))
                                            <source src="{{ Storage::url($assignment->reference_audio_url) }}" type="audio/mpeg">
                                        @else
                                            <source src="{{ $assignment->reference_audio_url }}" type="audio/mpeg">
                                        @endif
                                        Your browser does not support the audio element.
                                    </audio>
                                </div>
                                <p class="audio-note">
                                    <i class="fas fa-info-circle" aria-hidden="true"></i>
                                    Audio download is restricted for students
                                </p>
                            @else
                                {{-- Teacher view: Full audio controls --}}
                                <audio controls preload="metadata" aria-label="Reference recitation audio">
                                    @if(str_starts_with($assignment->reference_audio_url, 'references/'))
                                        <source src="{{ Storage::url($assignment->reference_audio_url) }}" type="audio/mpeg">
                                    @else
                                        <source src="{{ $assignment->reference_audio_url }}" type="audio/mpeg">
                                    @endif
                                    Your browser does not support the audio element.
                                </audio>
                            @endif

                            <p class="muted-note">
                                Listen to the correct pronunciation before recording your own recitation.
                            </p>
                        </div>
                    @endif
                </div>
            </section>

            <!-- Reference Materials -->
            @if($assignment->material)
                <section class="detail-card" aria-labelledby="reference-materials-heading">
                    <div class="section-kicker">Supporting resources</div>
                    <h2 class="section-title" id="reference-materials-heading">
                        <span class="section-icon"><i class="fas fa-book-open" aria-hidden="true"></i></span>
                        Reference Materials
                    </h2>

                    <div class="material-info">
                        <p class="material-title">{{ $assignment->material->title }}</p>

                        @if($assignment->material->items && $assignment->material->items->count() > 0)
                            <div class="material-list">
                                @foreach($assignment->material->items as $item)
                                    @if($item->type === 'youtube' && $item->path)
                                        @php
                                            preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $item->path, $ytMatch);
                                            $videoId = $ytMatch[1] ?? null;
                                        @endphp
                                        @if($videoId)
                                            <div class="material-video-wrap">
                                                @if($item->title)
                                                    <div class="material-video-title">
                                                        <i class="fab fa-youtube" aria-hidden="true"></i> {{ $item->title }}
                                                    </div>
                                                @endif
                                                <iframe
                                                    class="material-video"
                                                    width="100%"
                                                    height="200"
                                                    src="https://www.youtube.com/embed/{{ $videoId }}"
                                                    title="{{ $item->title ?: 'Reference video' }}"
                                                    frameborder="0"
                                                    loading="lazy"
                                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                                    allowfullscreen></iframe>
                                            </div>
                                        @endif
                                    @elseif(in_array($item->type, ['file','image']) && $item->path)
                                        <a href="{{ asset('storage/' . $item->path) }}" target="_blank" rel="noopener" class="material-link">
                                            <i class="fas fa-file-pdf" aria-hidden="true"></i>
                                            <span class="material-link-text">{{ $item->title ?: basename($item->path) }}</span>
                                            <i class="fas fa-external-link-alt external-icon" aria-hidden="true"></i>
                                        </a>
                                    @elseif($item->type === 'url' && $item->path)
                                        <a href="{{ $item->path }}" target="_blank" rel="noopener" class="material-link">
                                            <i class="fas fa-link" aria-hidden="true"></i>
                                            <span class="material-link-text">{{ $item->title ?: $item->path }}</span>
                                            <i class="fas fa-external-link-alt external-icon" aria-hidden="true"></i>
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <p class="empty-note">No items attached to this material.</p>
                        @endif

                        <div class="material-links">
                            <a href="{{ route('student.material.show', ['id' => $assignment->material->material_id, 'from' => 'assignment', 'assignment' => $assignment->assignment_id]) }}" class="material-link">
                                <i class="fas fa-book-open" aria-hidden="true"></i>
                                <span class="material-link-text">View Full Material</span>
                            </a>
                        </div>
                    </div>
                </section>
            @endif

            <!-- Assignment Info -->
            <section class="detail-card" aria-labelledby="assignment-info-heading">
                <h2 class="section-title" id="assignment-info-heading">
                    <span class="section-icon"><i class="fas fa-circle-info" aria-hidden="true"></i></span>
                    Assignment Information
                </h2>
                <div class="info-grid assignment-meta">
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-calendar-alt" aria-hidden="true"></i> Due Date</div>
                        <div class="info-value info-value-sm">{{ $assignment->due_date->format('F d, Y h:i A') }}</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-star" aria-hidden="true"></i> Total Marks</div>
                        <div class="info-value">{{ $assignment->total_marks }} points</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label"><i class="fas fa-microphone" aria-hidden="true"></i> Submission Type</div>
                        <div class="info-value info-value-sm">
                            <span class="submission-badge">
                                @if($assignment->is_voice_submission)
                                    <i class="fas fa-microphone" aria-hidden="true"></i> Voice Recording
                                @else
                                    <i class="fas fa-keyboard" aria-hidden="true"></i> Text Submission
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <!-- RIGHT COLUMN: Instructions + Your Submission -->
        <aside class="assignment-secondary">
            <!-- Instructions -->
            <section class="detail-card" aria-labelledby="instructions-heading">
                <div class="section-kicker">What to do</div>
                <h2 class="section-title" id="instructions-heading">
                    <span class="section-icon"><i class="fas fa-clipboard-list" aria-hidden="true"></i></span>
                    Instructions
                </h2>
                <div class="instructions-box">
                    <p class="instructions-text">{{ $assignment->instructions }}</p>
                </div>
            </section>

            <!-- Your Submission -->
            <section class="detail-card submission-card" aria-labelledby="submission-heading">
                @if(auth()->user()->role_id == 3)
                    <!-- Teacher View: Student Submission List -->
                    <div class="detail-section">
                        <h2 class="section-title" id="submission-heading">
                            <span class="section-icon"><i class="fas fa-clipboard-check" aria-hidden="true"></i></span>
                            Student Submissions Overview
                        </h2>

                        <div class="teacher-submissions-grid">
                            <div class="detail-section">
                                <h3 class="section-title"><i class="fas fa-check-circle" aria-hidden="true"></i> Submitted ({{ $submissions->count() }})</h3>
                                <div class="material-list scroll-list">
                                    @if($submissions->isEmpty())
                                        <p class="empty-note">No submissions yet</p>
                                    @else
                                        <ul class="plain-list">
                                            @foreach($submissions as $submission)
                                                <li class="material-info teacher-submission-item">
                                                    <span class="material-link-text">{{ $submission->student->name ?? 'Unknown' }}</span>
                                                    @if($submission->score)
                                                        <span class="submission-badge">{{ $submission->score->score }}/{{ $assignment->total_marks }}</span>
                                                    @else
                                                        <span class="muted-note">Not graded</span>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </div>

                            <div class="detail-section">
                                <h3 class="section-title"><i class="fas fa-exclamation-circle" aria-hidden="true"></i> Due ({{ $notSubmittedStudents->count() }})</h3>
                                <div class="material-list scroll-list">
                                    @if($notSubmittedStudents->isEmpty())
                                        <p class="empty-note">All students submitted</p>
                                    @else
                                        <ul class="plain-list">
                                            @foreach($notSubmittedStudents as $student)
                                                <li class="material-info teacher-submission-item">
                                                    <span class="material-link-text">{{ $student->name ?? 'Unknown' }}</span>
                                                    <span class="submission-badge">Pending</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @elseif(auth()->user()->role_id == 2 && $submission)
                    <!-- Student View: Their Own Submission -->
                    @php
                        $isGraded = ($submission->status ?? '') === 'graded';
                        $editingClosed = !empty($assignment->due_date) && now()->greaterThan($assignment->due_date);
                    @endphp
                    <div class="detail-section submission-state">
                        <h2 class="section-title" id="submission-heading">
                            <span class="section-icon"><i class="fas fa-check-circle" aria-hidden="true"></i></span>
                            Your Submission
                        </h2>

                        <div class="info-grid submission-meta">
                            <div class="info-item">
                                <div class="info-label"><i class="fas fa-clock" aria-hidden="true"></i> Submitted At</div>
                                <div class="info-value info-value-sm">
                                    {{ $submission->submitted_at ? $submission->submitted_at->format('F d, Y h:i A') : 'Processing...' }}
                                </div>
                            </div>
                            <div class="info-item">
                                <div class="info-label"><i class="fas fa-list-check" aria-hidden="true"></i> Status</div>
                                <div class="info-value info-value-sm">
                                    <span class="submission-badge">{{ $isGraded ? 'Graded' : 'Pending review' }}</span>
                                </div>
                            </div>
                            @if($isGraded && $submission->score)
                                <div class="info-item submission-score">
                                    <div class="info-label"><i class="fas fa-star" aria-hidden="true"></i> Teacher Score</div>
                                    <div class="info-value">{{ $submission->score->score ?? 'Not graded' }} / {{ $assignment->total_marks }}</div>
                                </div>
                            @endif
                        </div>

                        @if(!$isGraded)
                            <div class="pending-review-note" role="status">
                                <i class="fas fa-hourglass-half" aria-hidden="true"></i>
                                <div>
                                    <strong>Waiting for your teacher</strong>
                                    <p>Your recitation has been submitted. Your teacher has not marked it yet, so no grade or teacher feedback is shown. The AI check below is only a practice aid.</p>
                                </div>
                            </div>
                        @endif

                        @if($submission->audio_file_path)
                            <div class="audio-panel">
                                <div class="info-label"><i class="fas fa-microphone" aria-hidden="true"></i> Your Recording</div>
                                <audio controls preload="metadata" aria-label="Your submitted recording">
                                    <source src="{{ Storage::url($submission->audio_file_path) }}">
                                    Your browser does not support the audio element.
                                </audio>
                            </div>
                        @endif

                        @php
                            $analysis = $submission->tajweed_analysis;
                            $alignment = $submission->wordAlignment();
                            $alignmentItems = $alignment['items'] ?? [];
                            $alignmentSummary = $alignment['summary'] ?? [];
                            $overall = $analysis['overall_score'] ?? [];
                            $heardText = $analysis['whisper_transcription_raw']
                                ?? $analysis['whisper_transcription']
                                ?? $submission->transcription;
                            $ruleCards = [
                                [
                                    'key' => 'madd_analysis',
                                    'label' => 'Madd (Elongation)',
                                    'icon' => 'fa-water',
                                    'correct' => 'correct_elongations',
                                    'total' => 'total_elongations',
                                ],
                                [
                                    'key' => 'idgham_bila_ghunnah_analysis',
                                    'label' => 'Idgham Bila Ghunnah',
                                    'icon' => 'fa-wave-square',
                                    'correct' => 'correct_pronunciation',
                                    'total' => 'total_occurrences',
                                ],
                                [
                                    'key' => 'idgham_bi_ghunnah_analysis',
                                    'label' => 'Idgham Bi Ghunnah',
                                    'icon' => 'fa-water',
                                    'correct' => 'correct_pronunciation',
                                    'total' => 'total_occurrences',
                                ],
                            ];
                        @endphp

                        @if(!empty($alignmentItems))
                            <div class="transcription-panel recitation-check">
                                <div class="check-head">
                                    <div class="info-label"><i class="fas fa-headphones-simple" aria-hidden="true"></i> AI Recitation Check <span class="check-practice-tag">practice</span></div>
                                    @if(isset($overall['score']))
                                        <span class="check-score">{{ round((float) $overall['score']) }}<small>/100</small></span>
                                    @endif
                                </div>

                                <div class="check-stats">
                                    <div class="check-stat">
                                        <span class="check-stat-label">Words matched</span>
                                        <span class="check-stat-value">{{ (int) ($alignmentSummary['match'] ?? 0) }}<small>/{{ (int) ($alignmentSummary['expected_words'] ?? 0) }}</small></span>
                                    </div>
                                    <div class="check-stat">
                                        <span class="check-stat-label">Close / misheard</span>
                                        <span class="check-stat-value check-stat-value--warn">{{ (int) (($alignmentSummary['near'] ?? 0) + ($alignmentSummary['substitution'] ?? 0)) }}</span>
                                    </div>
                                    <div class="check-stat">
                                        <span class="check-stat-label">Not heard</span>
                                        <span class="check-stat-value check-stat-value--danger">{{ (int) ($alignmentSummary['missing'] ?? 0) }}</span>
                                    </div>
                                    <div class="check-stat">
                                        <span class="check-stat-label">Word accuracy</span>
                                        <span class="check-stat-value">{{ isset($overall['word_accuracy']) ? round((float) $overall['word_accuracy']) : round((float) ($overall['score'] ?? 0)) }}%</span>
                                    </div>
                                </div>

                                <div class="check-block">
                                    <div class="check-label">
                                        Expected words
                                        <span class="check-legend">
                                            <i class="legend-dot legend-dot--match"></i> matched
                                            <i class="legend-dot legend-dot--near"></i> close
                                            <i class="legend-dot legend-dot--missing"></i> not heard
                                        </span>
                                    </div>
                                    <div class="word-chips" dir="rtl" lang="ar">
                                        @foreach($alignmentItems as $item)
                                            @continue($item['status'] === 'extra')
                                            <span class="word-chip word-chip--{{ $item['status'] }}"@if(!empty($item['heard']) && $item['status'] !== 'match') title="AI heard: {{ $item['heard'] }}"@endif>
                                                <span class="word-chip-text">{{ $item['expected'] }}</span>
                                                @if(in_array($item['status'], ['near', 'substitution'], true))
                                                    <span class="word-chip-heard">heard: {{ $item['heard'] }}</span>
                                                @elseif($item['status'] === 'missing')
                                                    <span class="word-chip-heard">not heard</span>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                </div>

                                @if($heardText)
                                    <div class="check-block">
                                        <div class="check-label">What the AI heard</div>
                                        <div class="heard-line" dir="rtl" lang="ar">{{ $heardText }}</div>
                                    </div>
                                @endif

                                @if(($alignmentSummary['extra'] ?? 0) > 0)
                                    <p class="check-note">The AI also heard {{ (int) $alignmentSummary['extra'] }} extra word(s) that are not part of the expected passage.</p>
                                @endif

                                <p class="check-note">
                                    <i class="fas fa-circle-info" aria-hidden="true"></i>
                                    This is an AI practice check, not your teacher's grade. Speech recognition can mishear correct recitation, especially letters that sound similar. Amber words are close to what you recited; red words were not detected.
                                </p>
                            </div>

                            @php
                                $visibleRules = collect($ruleCards)->filter(function ($rule) use ($analysis) {
                                    return is_array($analysis[$rule['key']] ?? null);
                                });
                                $applicableRules = $visibleRules->filter(function ($rule) use ($analysis) {
                                    return !empty($analysis[$rule['key']]['rule_applicable']);
                                });
                            @endphp

                            @if($visibleRules->isNotEmpty())
                                <div class="transcription-panel rule-panel">
                                    <div class="info-label"><i class="fas fa-chart-simple" aria-hidden="true"></i> Tajweed Rule Check</div>
                                    @if($applicableRules->isEmpty())
                                        <p class="rule-summary">Madd, Idgham Bila Ghunnah and Idgham Bi Ghunnah are not present in this passage.</p>
                                    @else
                                    <div class="rule-grid">
                                        @foreach($visibleRules as $rule)
                                            @php
                                                $data = $analysis[$rule['key']];
                                                $applicable = !empty($data['rule_applicable']);
                                                $percentage = max(0, min(100, (float) ($data['percentage'] ?? 0)));
                                                $correctCount = (int) ($data[$rule['correct']] ?? 0);
                                                $totalCount = (int) ($data[$rule['total']] ?? 0);
                                            @endphp
                                            <div class="rule-card {{ $applicable ? '' : 'rule-card--na' }}">
                                                <div class="rule-card-head">
                                                    <span class="rule-name"><i class="fas {{ $rule['icon'] }}" aria-hidden="true"></i> {{ $rule['label'] }}</span>
                                                    @if($applicable)
                                                        <span class="rule-pct">{{ round($percentage) }}%</span>
                                                    @else
                                                        <span class="rule-pct rule-pct--na">N/A</span>
                                                    @endif
                                                </div>
                                                @if($applicable)
                                                    <div class="rule-meter" role="presentation"><span style="width: {{ $percentage }}%"></span></div>
                                                    <p class="rule-summary">{{ $correctCount }}/{{ $totalCount }} occurrence(s) heard correctly</p>
                                                    @if(!empty($data['issues']))
                                                        <ul class="rule-issues">
                                                            @foreach($data['issues'] as $issue)
                                                                <li>{{ $issue['word'] ?? '' }}{{ !empty($issue['issue']) ? ' — '.$issue['issue'] : '' }}</li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                @else
                                                    <p class="rule-summary">Not present in this passage.</p>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                    @if(!empty($analysis['madd_analysis']['rule_applicable']))
                                        <p class="check-note check-note--subtle">
                                            Madd is checked from the words the recognizer heard, not by measuring how long the vowel was held. If you elongated correctly but the recognizer missed the word, it can still be marked incorrect.
                                        </p>
                                    @endif
                                    @endif
                                </div>
                            @endif

                        @elseif($submission->transcription)
                            <div class="transcription-panel">
                                <div class="info-label"><i class="fas fa-language" aria-hidden="true"></i> Transcription</div>
                                <div class="transcription-arabic" dir="rtl" lang="ar">{{ $submission->transcription }}</div>
                            </div>
                        @endif

                        @if($isGraded && $submission->score && !empty($submission->score->feedback))
                            <div class="transcription-panel">
                                <div class="info-label"><i class="fas fa-comment-dots" aria-hidden="true"></i> Teacher Feedback</div>
                                <div class="feedback-box">
                                    <p class="feedback-text">{{ $submission->score->feedback }}</p>
                                </div>
                            </div>
                        @endif

                        @if($editingClosed)
                            <p class="editing-closed-note">
                                <i class="fas fa-lock" aria-hidden="true"></i>
                                The due date has passed, so this submission can no longer be edited or removed.
                            </p>
                        @else
                            <div class="submission-actions" aria-label="Submission actions">
                                <a href="{{ route('student.assignment.submit', $assignment->assignment_id) }}" class="btn btn-edit">
                                    <i class="fas fa-pen-to-square" aria-hidden="true"></i> Edit
                                </a>
                                <form action="{{ route('student.assignment.destroy', $assignment->assignment_id) }}" method="POST" class="inline-form" onsubmit="return confirm('Remove your submission? This cannot be undone.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-delete">
                                        <i class="fas fa-trash" aria-hidden="true"></i> Remove
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                @else
                    <!-- No Submission Yet - Placeholder -->
                    <div class="detail-section no-submission">
                        <div class="no-submission-icon"><i class="fas fa-microphone-lines" aria-hidden="true"></i></div>
                        <h3 id="submission-heading">No Submission Yet</h3>
                        <p>
                            @if(auth()->user()->role_id == 2)
                                Start recording your recitation to submit this assignment.
                            @else
                                Waiting for student submission.
                            @endif
                        </p>
                        @if(auth()->user()->role_id == 2)
                            <a href="{{ route('student.assignment.submit', $assignment->assignment_id) }}" class="btn btn-primary start-recording">
                                <i class="fas fa-microphone" aria-hidden="true"></i> Start Recording
                            </a>
                        @endif
                    </div>
                @endif
            </section>
        </aside>
    </div>
</div>
@endsection
