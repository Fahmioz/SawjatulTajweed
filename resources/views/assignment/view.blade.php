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
    
    </div>
@endif

@php
    $storedAnalysis = $submission->tajweed_analysis;
    if (is_string($storedAnalysis)) {
        $storedAnalysis = json_decode($storedAnalysis, true) ?: [];
    }
    $report = is_array($storedAnalysis) && ($storedAnalysis['source'] ?? null) === 'quranlab-web-sdk'
        ? ($storedAnalysis['report'] ?? [])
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
            $reqS = $acoustic['required_min_s'] ?? null;
            if ($reqS === null) {
                $reqCounts = $acoustic['required_counts'] ?? null;
                $reqS = $reqCounts >= 6 ? 1.8 : ($reqCounts >= 4 ? 1.0 : 0.45);
            }
            $maxS = $acoustic['required_max_s'] ?? ((($acoustic['required_counts'] ?? 2) >= 4) ? 2.5 : 1.25);
            $hold = '';
            if ($reason === 'missed') {
                $hold = (isset($acoustic['held_s']) && ($acoustic['available'] ?? true) !== false) ? ' (held ' . number_format((float) $acoustic['held_s'], 2) . 's, needs at least ' . number_format((float) $reqS, 2) . 's)' : ' (no hold of at least ' . number_format((float) $reqS, 2) . 's detected)';
            } elseif ($reason === 'too_long' && (isset($acoustic['held_s']) && ($acoustic['available'] ?? true) !== false) && $maxS !== null) {
                $hold = ' (held ' . number_format((float) $acoustic['held_s'], 2) . 's, max ' . number_format((float) $maxS, 2) . 's)';
            } elseif ((isset($acoustic['held_s']) && ($acoustic['available'] ?? true) !== false)) {
                $hold = ' (held ' . number_format((float) $acoustic['held_s'], 2) . 's, needs at least ' . number_format((float) $reqS, 2) . 's)';
            }
            $findings[] = ($reason === 'too_long' ? 'Madd held too long at unit ' : ($reason === 'missed' ? 'Madd missed at unit ' : 'Madd too short at unit ')) . ((int) ($item['i'] ?? -1) + 1) . $hold . ($reason === 'too_long' ? ' — shorten it to the required count.' : ($reason === 'missed' ? '.' : ' — hold the vowel slightly longer.'));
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
        if (!empty($item['flagged']['strict']) || ($item['verdict'] ?? '') === 'weak') $findings[] = 'Weak or missing Qalqalah bounce detected at unit ' . ((int) ($item['i'] ?? -1) + 1) . '.';
    }
    foreach (($engine['gemination'] ?? []) as $item) {
        if (!empty($item['flagged']['strict'])) $findings[] = 'Possible gemination signal at unit ' . ((int) ($item['i'] ?? -1) + 1) . '.';
    }
    foreach (($engine['words'] ?? []) as $item) {
        if (!empty($item['flagged']['strict'])) $findings[] = 'Possible broader pronunciation difference in word ' . ((int) ($item['i'] ?? -1) + 1) . '.';
    }
@endphp
@if($report)
<section class="analysis-section">
    <h3>Quran Lab TajweedFormer V4 practice check</h3>
    @if(!empty($report['heard_text']))
        <p class="transcription-text" dir="rtl" lang="ar">{{ $report['heard_text'] }}</p>
    @endif
    @if(($report['status'] ?? '') === 'judged')
        @if($findings)
            <ul class="quranlab-findings">
                @foreach($findings as $finding)
                    <li>{{ $finding }}</li>
                @endforeach
            </ul>
        @else
            <p>No supported signal crossed the current thresholds. This does not prove the recitation is correct.</p>
        @endif
        <p class="check-note">These preliminary signals are marked unverified by the model calibration. They are not a score or teacher grade.</p>
    @else
        <p>{{ $report['reason'] ?? 'No calibrated judgment was available for this recording.' }}</p>
    @endif
</section>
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
