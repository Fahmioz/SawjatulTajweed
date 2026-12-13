@extends('layouts.student')

@section('title', $submission ? 'Edit Submission' : 'Submit Assignment')
@section('user-role', 'Student • ' . ($submission ? 'Edit Work' : 'Submit Work'))

@section('navigation')
    @include('partials.student-nav')
@endsection

@section('page-styles')
    <link rel="stylesheet" href="{{ asset('css/submit-assignment.css') }}?v=11">
    <link rel="stylesheet" href="{{ asset('css/assignment-show.css') }}?v=4">
@endsection

@section('content')
<div class="container-grid submission-page">
    <!-- LEFT COLUMN - Assignment Info -->
    <div class="assignment-info-column">
        <div class="assignment-workspace-card">
            <div class="workspace-row workspace-row--heading">
                <div class="workspace-heading-main">
                    <span class="assignment-eyebrow"><i class="fas fa-book-quran"></i> Assignment workspace</span>
                    <h1>{{ $assignment->surah ? $assignment->surah . ' ' . $assignment->start_verse . '-' . ($assignment->end_verse ?? $assignment->start_verse) : 'Assignment' }}</h1>
                </div>
                <a href="{{ url()->previous() }}" class="back-link">
                    <i class="fas fa-arrow-left"></i>
                    Back to Classroom
                </a>
                <div class="assignment-meta">
                    <div class="meta-item-highlight">
                        <i class="fas fa-calendar"></i>
                        Due: {{ \Carbon\Carbon::parse($assignment->due_date)->format('M d, Y g:i A') }}
                    </div>
                    <div class="meta-item-highlight">
                        <i class="fas fa-star"></i>
                        {{ $assignment->total_marks }} Points
                    </div>
                </div>
            </div>

            @if($assignment->instructions)
            <div class="workspace-row workspace-row--instructions">
                <div class="workspace-row-label">
                    <i class="fas fa-info-circle"></i>
                    Instructions
                </div>
                <div class="instructions-text">{{ $assignment->instructions }}</div>
            </div>
            @endif

            @if($verses)
            @php
                $verseDisplay = is_array($verses) ? $verses : ['arabic_html' => (string) $verses, 'arabic_plain' => (string) $verses, 'translation' => ''];
            @endphp
            <div class="workspace-row workspace-row--verses">
                <div class="workspace-row-label">
                    <i class="fas fa-book-quran"></i>
                    Verses to Recite
                </div>
                <div class="verses-display" dir="rtl" lang="ar">
                    @if(!empty($verseDisplay['arabic_html']))
                        {!! $verseDisplay['arabic_html'] !!}
                    @else
                        {!! nl2br(e($verseDisplay['arabic_plain'] ?? '')) !!}
                    @endif
                </div>
                @if(!empty($verseDisplay['translation']))
                <div class="verse-translation">
                    {!! nl2br(e($verseDisplay['translation'])) !!}
                </div>
                @endif
            </div>
            @endif
        </div>
        
        @if($assignment->tajweed_rules)
        <div class="tajweed-rules-card">
            <div class="info-card-title">
                <i class="fas fa-star"></i>
                Focus on These Tajweed Rules
            </div>
            <div class="rules-list">
                @foreach((array)$assignment->tajweed_rules as $rule)
                    <span class="rule-badge">{{ $rule }}</span>
                @endforeach
            </div>
        </div>
        @endif

        @if($assignment->material)
        <div class="info-card reference-material-card">
            <div class="info-card-title">
                <i class="fas fa-book-open"></i>
                Reference Material
            </div>
            <p class="material-intro">
                Review this material before submitting your assignment.
            </p>

            {{-- Show individual items (PDFs, YouTube, URLs) if available --}}
            @if($assignment->material->items && $assignment->material->items->count() > 0)
                <div class="material-items">
                    @foreach($assignment->material->items as $item)
                        @if($item->type === 'youtube' && $item->path)
                            @php
                                preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $item->path, $ytMatch);
                                $videoId = $ytMatch[1] ?? null;
                            @endphp
                            @if($videoId)
                            <div class="material-video">
                                @if($item->title)
                                    <div class="material-video-title">
                                        <i class="fab fa-youtube"></i> {{ $item->title }}
                                    </div>
                                @endif
                                <iframe width="100%" height="200"
                                    src="https://www.youtube.com/embed/{{ $videoId }}"
                                    title="{{ $item->title ?: 'Reference video' }}"
                                    frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                    allowfullscreen></iframe>
                            </div>
                            @endif
                        @elseif(in_array($item->type, ['file','image']) && $item->path)
                            <a href="{{ asset('storage/' . $item->path) }}" target="_blank" rel="noopener" class="material-file-link">
                                <i class="fas fa-file-pdf"></i>
                                <span>{{ $item->title ?: basename($item->path) }}</span>
                                <i class="fas fa-external-link-alt material-external-icon"></i>
                            </a>
                        @elseif($item->type === 'url' && $item->path)
                            <a href="{{ $item->path }}" target="_blank" rel="noopener" class="material-file-link">
                                <i class="fas fa-link"></i>
                                <span>{{ $item->title ?: $item->path }}</span>
                                <i class="fas fa-external-link-alt material-external-icon"></i>
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif

            <a href="{{ route('student.material.show', ['id' => $assignment->material->material_id, 'from' => 'assignment', 'assignment' => $assignment->assignment_id]) }}" class="material-view-all">
                <i class="fas fa-book"></i>
                <span>View Full Material: {{ $assignment->material->title }}</span>
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        @endif
    </div>
    
    <!-- RIGHT COLUMN - Submission Form -->
    <div class="submission-column">
        <div class="submission-card">
            <div class="submission-card-title">
                <i class="fas fa-microphone"></i>
                {{ $submission ? 'Edit Your Submission' : 'Submit Your Work' }}
            </div>

            @if($editingClosed)
                <div class="info-card">
                    <div class="info-card-title"><i class="fas fa-lock"></i> Editing Closed</div>
                    <p class="field-help">The due date has passed, so this submission can no longer be edited or removed. It is waiting for your teacher to mark it.</p>
                    <a href="{{ route('assignment.show', $assignment->assignment_id) }}" class="material-view-all">
                        <i class="fas fa-arrow-right"></i>
                        <span>View Submission Details</span>
                    </a>
                </div>
            @else
            <form id="submissionForm" action="{{ route('student.assignment.store', $assignment->assignment_id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                
                @if($assignment->is_voice_submission)
                @if($submission && $submission->audio_file_path)
                <!-- Currently submitted recording -->
                <div class="info-card current-submission-card">
                    <div class="info-card-title"><i class="fas fa-check-circle"></i> Currently Submitted Recording</div>
                    <audio controls preload="metadata" class="audio-player" src="{{ \Storage::url($submission->audio_file_path) }}">
                        Your browser does not support the audio element.
                    </audio>
                    <p class="field-help">Leave blank to keep your current recording, or replace it with a new one.</p>
                </div>
                @endif

                <!-- Submission Method Choice -->
                <fieldset class="method-choice">
                    <legend class="method-choice-label">Choose Submission Method</legend>
                    <div class="method-choice-grid">
                        <label class="method-card" onclick="showRecordingInterface()">
                            <input type="radio" name="submission_method" value="record" checked>
                            <span class="method-icon" aria-hidden="true"><i class="fas fa-microphone"></i></span>
                            <span class="method-copy">
                                <span class="method-title">Record Now</span>
                                <span class="method-description">Record your recitation directly in the browser</span>
                            </span>
                        </label>

                        <label class="method-card" onclick="showUploadInterface()">
                            <input type="radio" name="submission_method" value="upload">
                            <span class="method-icon" aria-hidden="true"><i class="fas fa-cloud-arrow-up"></i></span>
                            <span class="method-copy">
                                <span class="method-title">Upload File</span>
                                <span class="method-description">Upload a pre-recorded audio file</span>
                            </span>
                        </label>
                    </div>
                </fieldset>
                
                <!-- Recording Interface -->
                <div class="recording-interface" id="recordingInterface">
                    <div class="recording-status">
                        <div class="status-text" id="recordingStatus">Ready to record</div>
                        <div class="recording-timer" id="recordingTimer">00:00</div>
                        <div class="mic-level-wrap">
                            <div class="mic-level" aria-hidden="true"><span id="micLevelBar"></span></div>
                            <p class="mic-level-label">Mic level — keep it steady; if it drops, move closer to the mic</p>
                        </div>
                    </div>
                    
                    <div class="control-buttons">
                        <button type="button" class="btn-record" id="startRecordBtn" onclick="startRecording()">
                            <i class="fas fa-circle"></i> Start Recording
                        </button>
                        <button type="button" class="btn-stop" id="stopRecordBtn" onclick="stopRecording()" disabled>
                            <i class="fas fa-stop"></i> Stop
                        </button>
                    </div>
                    
                    <div id="audioPlayback" class="audio-playback" hidden>
                        <div class="playback-title">🎵 Preview Your Recording</div>
                        <audio id="audioPlayer" class="audio-player" controls></audio>
                        <button type="button" class="btn-delete" onclick="deleteRecording()">
                            <i class="fas fa-trash"></i> Delete & Re-record
                        </button>
                    </div>
                    
                    <input type="hidden" name="recorded_audio" id="recordedAudio">
                    <input type="hidden" name="transcription" id="transcriptionInput">
                    <input type="hidden" name="quranlab_analysis" id="quranlabAnalysis">
                </div>
                
                <!-- Upload Interface -->
                <div class="upload-interface" id="uploadInterface" hidden>
                    <div class="upload-icon" aria-hidden="true"><i class="fas fa-cloud-arrow-up"></i></div>
                    <input type="file" name="audio_file" id="audioFileInput" class="file-input" accept="audio/*,video/webm,video/mp4" onchange="showFileName(this)">
                    <div class="upload-info">
                        Supported: MP3, WAV, M4A, WEBM, MP4<br>
                        Maximum size: 10MB
                    </div>
                    <div id="selectedFileName" class="selected-file"></div>
                </div>

                <section class="quranlab-recitation" id="quranLabRecitation" aria-labelledby="quranLabHeading">
                    <div class="quranlab-recitation__header">
                        <div>
                            <h3 id="quranLabHeading">Quran Lab TajweedFormer V4</h3>
                            <p id="quranLabStatus" role="status" aria-live="polite">Preparing on-device Tajweed feedback…</p>
                            <span id="quranLabSpinner" class="quranlab-spinner" aria-hidden="true" hidden></span>
                        </div>
                        <div class="quranlab-recitation__controls">
                            <span class="quranlab-recitation__badge">Practice aid only</span>
                            <button type="button" id="showResultBtn" class="btn-record" onclick="openSubmissionResultModal()" hidden>
                                <i class="fas fa-chart-column"></i> Show result
                            </button>
                        </div>
                    </div>
                    <div class="quranlab-recitation__heard" id="quranLabHeard" dir="rtl" lang="ar" aria-live="polite"></div>
                </section>

                @else
                <!-- Text Submission -->
                <div class="text-submission-panel">
                    <label class="field-label" for="textSubmission">Your Response</label>
                    <textarea id="textSubmission" name="text_submission" rows="8" required>{{ old('text_submission', $submission->text_submission ?? '') }}</textarea>
                </div>
                @endif
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit" id="submitBtn">
                        <i class="fas fa-paper-plane"></i> {{ $submission ? 'Save Changes' : 'Submit Assignment' }}
                    </button>
                </div>
            </form>

            @if($submission)
                <form action="{{ route('student.assignment.destroy', $assignment->assignment_id) }}" method="POST" class="form-actions" onsubmit="return confirm('Remove your submission? This cannot be undone.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-delete">
                        <i class="fas fa-trash"></i> Remove Submission
                    </button>
                </form>
            @endif
            @endif
        </div>
    </div>
</div>

<!-- Tajweed feedback modal: opens after Stop; Close/backdrop dismisses it, Show result reopens it. -->
<div class="analysis-modal" id="submissionResultModal" hidden onclick="if (event.target === this) closeSubmissionResultModal()">
    <div class="analysis-modal-panel" role="dialog" aria-modal="true" aria-labelledby="submissionResultTitle">
        <div class="analysis-modal-header">
            <div>
                <span class="student-page-eyebrow">RECITATION CHECK</span>
                <h2 id="submissionResultTitle">Your Tajweed feedback</h2>
                <p>Qalqalah and Madd are checked across the whole assignment. This is practice feedback, not your teacher&rsquo;s grade.</p>
            </div>
            <button type="button" class="analysis-modal-close" onclick="closeSubmissionResultModal()" aria-label="Close results">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="analysis-modal-body">
            <div id="submissionAnalysisLoading" class="quranlab-loading" hidden>
                <span class="quranlab-spinner quranlab-spinner--large" aria-hidden="true"></span>
                <p>Checking your recitation…</p>
            </div>
            <div id="submissionAnalysisResults" class="analysis-results" aria-live="polite"></div>
            <p style="color: var(--submit-muted, #98a2bb); font-size: .8rem; line-height: 1.7; margin-top: 14px;">
                Any detected signals are preliminary and unverified by the model calibration. They are not a score or teacher grade.
            </p>
        </div>
        <div class="analysis-modal-footer">
            <button type="button" class="btn-submit" onclick="closeSubmissionResultModal()">Close results</button>
        </div>
    </div>
</div>

<!-- Submitting Overlay: visible only while a submission is actively processing. -->
<div id="submittingOverlay" class="submitting-overlay" hidden>
    <div class="submitting-content" role="status" aria-live="polite">
        <div class="spinner" aria-hidden="true"></div>
        <h3>Processing Your Submission...</h3>
        <p>Saving your submission…</p>
    </div>
</div>

<script>
    window.ASSIGNMENT_SUBMIT_CONFIG = {
        isVoice: @json((bool) $assignment->is_voice_submission),
        hasCurrentAudio: @json((bool) ($submission && $submission->audio_file_path)),
        surahNumber: @json($surahNumber ?? null),
        ayahFrom: @json((int) $assignment->start_verse),
        ayahTo: @json((int) ($assignment->end_verse ?? $assignment->start_verse)),
        expectedText: @json(is_array($verses) ? ($verses['arabic_plain'] ?? '') : (string) ($verses ?? '')),
        defaultSubmitLabel: @json($submission ? 'Save Changes' : 'Submit Assignment'),
    };
</script>
<script src="{{ asset('js/assignment-submit.js') }}?v=9"></script>
@vite('resources/js/quranlab-recitation.js')
@endsection
