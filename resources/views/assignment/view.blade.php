@extends('layouts.student')

@section('title', 'View Submission')
@section('user-role', 'Student • View Submission')

@section('navigation')
    @include('partials.student-nav')
@endsection

@section('content')
<!-- Assignment Header -->
<div class="assignment-header">
    <a href="{{ route('classroom.show', $assignment->class_id) }}" class="back-button" style="position: absolute; top: 20px; right: 30px; z-index: 10;">
        <i class="fas fa-arrow-left"></i> Back to Classroom
    </a>
    
    <div class="header-content">
        <h1>
            @if($assignment->surah)
                📖 {{ $assignment->surah }} ({{ $assignment->start_verse }}@if($assignment->end_verse)-{{ $assignment->end_verse }}@endif)
            @else
                {{ $assignment->material ? $assignment->material->title : 'Assignment' }}
            @endif
        </h1>
        <p>{{ $assignment->classroom->class_name }}</p>
    </div>
    <div style="text-align: right; margin-top: 50px;">
        @php
            $isGradedSubmission = ($submission->status ?? '') === 'graded';
            $score = $isGradedSubmission
                ? \App\Models\Score::where('assignment_id', $assignment->assignment_id)
                    ->where('user_id', Auth::id())
                    ->first()
                : null;
        @endphp
        @if($score)
            <div class="status-badge status-graded">
                🏆 Teacher Score: {{ $score->score }}/{{ $assignment->total_marks }}
            </div>
        @else
            <div class="status-badge status-pending">
                ⏳ Pending review
            </div>
        @endif
        <div class="submitted-date">
            Submitted: {{ $submission->submitted_at->format('M d, Y h:i A') }}
        </div>
    </div>
</div>

<!-- Info Grid -->
<div class="info-grid">
    <div class="info-card">
        <div class="info-label"><i class="fas fa-calendar"></i> Due Date</div>
        <div class="info-value">{{ $assignment->due_date->format('M d, Y h:i A') }}</div>
    </div>
    <div class="info-card">
        <div class="info-label"><i class="fas fa-trophy"></i> Total Marks</div>
        <div class="info-value">{{ $assignment->total_marks }} points</div>
    </div>
</div>

<!-- Text Submission -->
@if($submission->text_submission)
<div class="content-card">
    <h3 class="card-title">📄 Your Written Response</h3>
    <p class="text-content">{{ $submission->text_submission }}</p>
</div>
@endif

<!-- Audio Submission -->
@if($submission->audio_file_path)
<div class="content-card">
    <h3 class="card-title">🎤 Audio Recording</h3>
    @php
        $audioUrl = \Storage::url($submission->audio_file_path);
        $audioExt = pathinfo($submission->audio_file_path, PATHINFO_EXTENSION);
        $mimeTypes = [
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'webm' => 'audio/webm',
            'm4a' => 'audio/mp4',
            'ogg' => 'audio/ogg',
        ];
        $detectedMime = $mimeTypes[strtolower($audioExt)] ?? 'audio/mpeg';
    @endphp
    <audio controls preload="auto" class="audio-player" src="{{ $audioUrl }}">
        <source src="{{ $audioUrl }}" type="{{ $detectedMime }}">
        Your browser does not support the audio element.
    </audio>
    <div class="audio-info">
        <div class="audio-filename">
            📁 {{ basename($submission->audio_file_path) }}
        </div>
        <a href="{{ $audioUrl }}" download="{{ basename($submission->audio_file_path) }}" class="download-btn">
            <i class="fas fa-download"></i> Download
        </a>
    </div>
    
    @if($submission->transcription)
    @php
        $analysisForTranscription = is_string($submission->tajweed_analysis)
            ? json_decode($submission->tajweed_analysis, true)
            : ($submission->tajweed_analysis ?? []);

        // Restore diacritics for display only by aligning to the expected text.
        $transcriptionDisplay = $submission->transcription;
        $expectedRestore = $analysisForTranscription['expected_text'] ?? '';
        if ($expectedRestore === '') {
            $expectedRestore = preg_replace('/<[^>]+>/u', ' ', (string) ($submission->assignment->expected_recitation ?? ''));
        }
        $expectedRestore = html_entity_decode($expectedRestore, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $expectedRestore = preg_replace('/[\x{0660}-\x{0669}0-9]/u', '', $expectedRestore);
        $expectedRestore = preg_replace('/\s+/u', ' ', trim($expectedRestore));

        if ($expectedRestore !== '') {
            $normRestore = static function ($s) {
                $s = html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06ED}]/u', '', $s);
                $s = str_replace('ـ', '', $s);
                $s = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $s);
                $s = str_replace(['ى'], 'ي', $s);
                $s = str_replace('ة', 'ه', $s);
                return preg_replace('/[^\p{Arabic}]/u', '', $s);
            };
            $diacByNorm = [];
            foreach (preg_split('/\s+/u', trim($expectedRestore)) as $ew) {
                if ($ew === '') {
                    continue;
                }
                $n = $normRestore($ew);
                if ($n !== '' && !isset($diacByNorm[$n])) {
                    $diacByNorm[$n] = $ew;
                }
            }
            $restoredTokens = [];
            foreach (preg_split('/\s+/u', trim($transcriptionDisplay)) as $tok) {
                if ($tok === '') {
                    continue;
                }
                if ($tok === '۝' || str_contains($tok, '۝')) {
                    $restoredTokens[] = $tok;
                    continue;
                }
                $n = $normRestore($tok);
                if (isset($diacByNorm[$n])) {
                    $restoredTokens[] = $diacByNorm[$n];
                    continue;
                }
                $best = '';
                $bestScore = 0;
                foreach ($diacByNorm as $en => $ew) {
                    similar_text($n, $en, $p);
                    if ($p > $bestScore && $p >= 60) {
                        $bestScore = $p;
                        $best = $ew;
                    }
                }
                $restoredTokens[] = $best !== '' ? $best : $tok;
            }
            $transcriptionDisplay = implode(' ', $restoredTokens);
        }

        $pauseMarkerCount = $analysisForTranscription['pause_markers']['count'] ?? 0;
    @endphp
    <div class="transcription-box">
        <div class="transcription-header">
            <span class="transcription-title">📝 AI Transcription</span>
            <span class="ai-badge">Whisper (Tarteel AI model)</span>
        </div>
        <p class="transcription-text">{{ $transcriptionDisplay }}</p>
        @if($pauseMarkerCount > 0)
            <div style="margin-top: 10px; font-size: 0.85rem; color: #0a5c36;">
                Note: The symbol ۝ marks a pause in your recitation and does not reduce word accuracy.
            </div>
        @endif
    </div>
    @endif
</div>
@endif

<!-- Tajweed Analysis -->
@if($submission->tajweed_analysis)
    @php
        $analysis = is_string($submission->tajweed_analysis) 
            ? json_decode($submission->tajweed_analysis, true) 
            : $submission->tajweed_analysis;
    @endphp
    
    @if(isset($analysis['overall_score']))
    @php
        $overall = $analysis['overall_score'];
        $wordAccuracy = $overall['word_accuracy'] ?? ($analysis['text_accuracy'] ?? null);
        $referenceSimilarity = $overall['reference_similarity'] ?? null;
        $tajweedRulesScore = $overall['tajweed_rules_score'] ?? null;
    @endphp
    <div class="analysis-section">
        <div class="analysis-header">
            <div class="score-badge">{{ $analysis['overall_score']['score'] ?? 0 }}%</div>
            <div class="score-details">
                <h3>✨ AI Practice Analysis</h3>
                <p class="score-feedback">{{ $analysis['overall_score']['feedback'] ?? 'Analysis complete' }}</p>
            </div>
        </div>
        
        @if($wordAccuracy !== null || $tajweedRulesScore !== null || $referenceSimilarity !== null || isset($analysis['madd_analysis']) || isset($analysis['idgham_bila_ghunnah_analysis']) || isset($analysis['idgham_bi_ghunnah_analysis']))
        <div class="metrics-grid">
            @if($tajweedRulesScore !== null)
            <div class="metric-card">
                <div class="metric-icon">📘</div>
                <div class="metric-title">Tajweed Rules Score</div>
                <div class="metric-value">{{ number_format($tajweedRulesScore, 2) }}%</div>
                <div class="metric-subtitle">Main grading component (75%)</div>
            </div>
            @endif

            @if($wordAccuracy !== null)
            <div class="metric-card">
                <div class="metric-icon">📖</div>
                <div class="metric-title">Word Accuracy</div>
                <div class="metric-value">{{ number_format($wordAccuracy, 2) }}%</div>
                <div class="metric-subtitle">Word-level precision (20%)</div>
            </div>
            @endif

            @if($referenceSimilarity !== null)
            <div class="metric-card">
                <div class="metric-icon">🎵</div>
                <div class="metric-title">Reference Similarity</div>
                <div class="metric-value">{{ number_format($referenceSimilarity, 2) }}%</div>
                <div class="metric-subtitle">Rhythm/tone alignment (5%)</div>
            </div>
            @endif
            
            @php
                $ruleCards = [
                    [
                        'key' => 'madd_analysis',
                        'icon' => '📏',
                        'title' => 'Madd (Elongation)',
                        'color' => '#d4af37',
                        'correct_key' => 'correct_elongations',
                        'total_key' => 'total_elongations',
                    ],
                    [
                        'key' => 'idgham_bila_ghunnah_analysis',
                        'icon' => '🔡',
                        'title' => 'Idgham Bila Ghunnah',
                        'color' => '#ff9800',
                        'correct_key' => 'correct_pronunciation',
                        'total_key' => 'total_occurrences',
                    ],
                    [
                        'key' => 'idgham_bi_ghunnah_analysis',
                        'icon' => '🌀',
                        'title' => 'Idgham Bi Ghunnah',
                        'color' => '#1abc9c',
                        'correct_key' => 'correct_pronunciation',
                        'total_key' => 'total_occurrences',
                    ],
                ];
            @endphp

            @foreach($ruleCards as $ruleCard)
                @if(isset($analysis[$ruleCard['key']]))
                    @php
                        $ruleData = $analysis[$ruleCard['key']];
                        $isApplicable = $ruleData['rule_applicable'] ?? true;
                    @endphp
                    <div class="metric-card">
                        <div class="metric-icon">{{ $ruleCard['icon'] }}</div>
                        <div class="metric-title">{{ $ruleCard['title'] }}</div>
                        <div class="metric-value" style="color: {{ $ruleCard['color'] }};">{{ $ruleData['percentage'] ?? 0 }}%</div>
                        <div class="metric-subtitle">
                            @if($isApplicable)
                                {{ $ruleData[$ruleCard['correct_key']] ?? 0 }}/{{ $ruleData[$ruleCard['total_key']] ?? 0 }} correct
                            @else
                                Not present in the verse
                            @endif
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
        @endif
    </div>
    @endif
@endif

<!-- Teacher Feedback -->
@if($isGradedSubmission && ($submission->teacher_feedback || (isset($score) && $score && $score->feedback)))
<div class="feedback-card">
    <h3 class="feedback-title">👨‍🏫 Teacher Feedback</h3>
    <p class="feedback-text">{{ $submission->teacher_feedback ?? $score->feedback ?? 'No feedback yet.' }}</p>
</div>
@endif

<!-- Assignment Material -->
@if($assignment->material)
<div class="content-card">
    <div class="material-card">
        <h4 class="material-title">📚 Assignment Material: {{ $assignment->material->title }}</h4>
        <a href="{{ route('student.material.show', $assignment->material->material_id) }}" class="material-link">
            View Material <i class="fas fa-arrow-right"></i>
        </a>
    </div>
</div>
@endif
@endsection
